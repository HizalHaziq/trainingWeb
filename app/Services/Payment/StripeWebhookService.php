<?php

namespace App\Services\Payment;

use App\Exceptions\PaymentException;
use App\Models\PaymentAttempt;
use App\Models\PaymentWebhookEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class StripeWebhookService
{
    public function __construct(public StripeGateway $gateway) {}

    /** @return array{status: int, message: string} */
    public function process(Request $request): array
    {
        if (strlen($request->getContent()) > 1048576) {
            return ['status' => 413, 'message' => 'Webhook payload exceeds the accepted size.'];
        }
        try {
            $stripeEvent = $this->gateway->verifiedEvent($request);
        } catch (Throwable) {
            return ['status' => 400, 'message' => 'Invalid Stripe test webhook signature or environment.'];
        }
        $object = $stripeEvent->data->object->toArray();
        $eventId = (string) $stripeEvent->id;
        $type = (string) $stripeEvent->type;
        if (! str_starts_with($eventId, 'evt_') || empty($object['id'])) {
            return ['status' => 400, 'message' => 'Invalid Stripe event identity.'];
        }
        $event = PaymentWebhookEvent::firstOrCreate(['provider' => 'stripe', 'provider_event_id' => $eventId], [
            'event_type' => $type, 'payload' => ['id' => $eventId, 'type' => $type, 'object_id' => $object['id'],
                'livemode' => false, 'created' => $stripeEvent->created, 'body_sha256' => hash('sha256', $request->getContent())],
            'signature_valid' => true, 'processed' => false, 'ip_address' => $request->ip(),
        ]);
        if ($event->processed) {
            return ['status' => 200, 'message' => 'Stripe event already processed.'];
        }
        try {
            if (in_array($type, ['refund.created', 'refund.updated', 'refund.failed', 'charge.refund.updated'], true)) {
                $refund = $this->gateway->refund($object['id']);
                $refundAttempt = PaymentAttempt::where('provider', 'stripe')->where(function ($query) use ($refund): void {
                    $query->where('payment_intent_id', $refund['payment_intent']);
                    if (! empty($refund['payment_metadata']['attempt_reference'])) {
                        $query->orWhere('reference', $refund['payment_metadata']['attempt_reference']);
                    }
                })->first();
                $refundCheckout = $refundAttempt?->checkout_session_id ? $this->gateway->checkout($refundAttempt->checkout_session_id) : null;
                DB::transaction(function () use ($event, $refund, $refundAttempt, $refundCheckout): void {
                    $locked = PaymentWebhookEvent::whereKey($event->id)->lockForUpdate()->firstOrFail();
                    if (! $locked->processed) {
                        if ($refundAttempt && $refundCheckout) {
                            app(StripePaymentService::class)->apply($refundAttempt, $refundCheckout);
                        }
                        RefundService::applyStripeRefund($refund);
                        $locked->update(['processed' => true, 'processing_error' => null]);
                    }
                }, 5);
            } elseif (in_array($type, ['checkout.session.completed', 'checkout.session.async_payment_succeeded',
                'checkout.session.async_payment_failed', 'checkout.session.expired', 'payment_intent.payment_failed'], true)) {
                $attempt = $type === 'payment_intent.payment_failed'
                    ? PaymentAttempt::where('provider', 'stripe')->where(function ($query) use ($object): void {
                        $query->where('payment_intent_id', $object['id']);
                        if (! empty($object['metadata']['attempt_reference'])) {
                            $query->orWhere('reference', $object['metadata']['attempt_reference']);
                        }
                    })->first()
                    : PaymentAttempt::where('provider', 'stripe')->where(function ($query) use ($object): void {
                        $query->where('checkout_session_id', $object['id']);
                        if (! empty($object['metadata']['attempt_reference'])) {
                            $query->orWhere('reference', $object['metadata']['attempt_reference']);
                        }
                    })->first();
                if (! $attempt) {
                    $event->update(['processed' => true, 'processing_error' => 'Event does not belong to a local Stripe checkout.']);

                    return ['status' => 200, 'message' => 'Unrelated test checkout event recorded.'];
                }
                $sessionId = str_starts_with($type, 'checkout.session.') ? $object['id'] : $attempt->checkout_session_id;
                if (! $sessionId) {
                    throw new PaymentException('Checkout identity is not yet available; retry this event.');
                }
                $checkout = $this->gateway->checkout($sessionId);
                DB::transaction(function () use ($event, $attempt, $checkout, $eventId, $stripeEvent): void {
                    $locked = PaymentWebhookEvent::whereKey($event->id)->lockForUpdate()->firstOrFail();
                    if ($locked->processed) {
                        return;
                    }
                    if (! $attempt->checkout_session_id) {
                        $attempt->update(['checkout_session_id' => $checkout['id']]);
                    }
                    app(StripePaymentService::class)->apply($attempt, $checkout, $eventId, (int) $stripeEvent->created);
                    $locked->update(['processed' => true, 'processing_error' => null]);
                }, 5);
            } else {
                $event->update(['processed' => true, 'processing_error' => 'Unsupported event recorded without a financial transition.']);
            }

            return ['status' => 200, 'message' => 'Stripe test event processed.'];
        } catch (Throwable) {
            $event->update(['processing_error' => 'Stripe state could not be applied safely. Retry delivery or reconciliation.']);

            return ['status' => 503, 'message' => 'Stripe event processing is pending verification. Please retry.'];
        }
    }
}
