<?php

namespace App\Services\Payment;

use App\Contracts\PaymentGatewayInterface;
use App\DTOs\Payment\BillCreationRequest;
use App\DTOs\Payment\GatewayBillResult;
use App\DTOs\Payment\WebhookPayload;
use App\Exceptions\PaymentException;
use App\Models\Refund;
use Illuminate\Http\Request;
use Stripe\Event;
use Stripe\Exception\ApiErrorException;
use Stripe\StripeClient;
use Stripe\Webhook;
use Throwable;

class StripeGateway implements PaymentGatewayInterface
{
    public function getProviderName(): string
    {
        return 'stripe';
    }

    public function getEnvironment(): string
    {
        return 'test';
    }

    public function isConfigured(): bool
    {
        if (app()->isProduction()) {
            return false;
        }

        $config = config('payment.gateways.stripe');

        return ($config['mode'] ?? null) === 'test'
            && str_starts_with((string) ($config['secret'] ?? ''), 'sk_test_')
            && (empty($config['key']) || str_starts_with($config['key'], 'pk_test_'));
    }

    public function assertConfigured(): void
    {
        if (! config('payment.external_payments_enabled', false) || ! $this->isConfigured()) {
            throw new PaymentException(PaymentService::ONLINE_PAYMENT_UNAVAILABLE);
        }
    }

    protected function client(): StripeClient
    {
        $this->assertConfigured();

        return new StripeClient([
            'api_key' => config('payment.gateways.stripe.secret'),
            'max_network_retries' => 1,
        ]);
    }

    /** @param array<string, mixed> $object */
    public function assertTestObject(array $object): void
    {
        if (($object['livemode'] ?? null) !== false) {
            throw new PaymentException('Stripe returned a live or unverified object. Test processing was refused.');
        }
    }

    public function createBill(BillCreationRequest $request): GatewayBillResult
    {
        try {
            $this->assertConfigured();
            if (strtoupper($request->currency) !== 'MYR' || $request->amountCents < 200
                || $request->amountCents > config('payment.gateways.stripe.max_amount_cents')
                || $request->quantity < 1 || ! $request->reference1 || ! $request->reference2 || ! $request->paymentReference) {
                throw new PaymentException('Stripe checkout requires MYR, at least RM 2.00, a valid participant count and verified internal references.');
            }
            $metadata = [
                'registration_reference' => $request->reference1,
                'attempt_reference' => $request->reference2,
                'payment_reference' => $request->paymentReference,
            ];
            $unitAmount = intdiv($request->amountCents, $request->quantity);
            $remainder = $request->amountCents % $request->quantity;
            $items = [];
            foreach ([$unitAmount => $request->quantity - $remainder, $unitAmount + 1 => $remainder] as $amount => $quantity) {
                if ($quantity > 0) {
                    $items[] = ['quantity' => $quantity, 'price_data' => [
                        'currency' => 'myr', 'unit_amount' => $amount,
                        'product_data' => ['name' => mb_substr($request->description, 0, 200)],
                    ]];
                }
            }
            $session = $this->client()->checkout->sessions->create([
                'mode' => 'payment',
                ...($request->collectBillingAddress ? ['billing_address_collection' => 'required'] : []),
                'line_items' => $items, 'client_reference_id' => $request->reference2,
                'metadata' => $metadata, 'payment_intent_data' => ['metadata' => $metadata],
                'success_url' => $request->redirectUrl,
                'cancel_url' => $request->cancelUrl,
                'expires_at' => $request->providerExpiresAt ?? now()->addMinutes(31)->timestamp,
                'custom_text' => ['submit' => ['message' => 'STRIPE TEST MODE — NO REAL MONEY CHARGED']],
            ], ['idempotency_key' => 'checkout:'.$request->reference2])->toArray();
            $this->assertTestObject($session);
            $url = (string) ($session['url'] ?? '');
            if (! str_starts_with((string) ($session['id'] ?? ''), 'cs_test_')
                || parse_url($url, PHP_URL_SCHEME) !== 'https' || parse_url($url, PHP_URL_HOST) !== 'checkout.stripe.com') {
                throw new PaymentException('Stripe returned an invalid hosted test checkout.');
            }

            return new GatewayBillResult(successful: true, url: $url,
                rawResponse: $this->safeSession($session), checkoutSessionId: $session['id'],
                paymentIntentId: is_string($session['payment_intent'] ?? null) ? $session['payment_intent'] : null);
        } catch (PaymentException $exception) {
            return GatewayBillResult::failure($exception->getMessage());
        } catch (ApiErrorException $exception) {
            return GatewayBillResult::failure(PaymentService::ONLINE_PAYMENT_UNAVAILABLE,
                ['definitive_failure' => in_array($exception->getHttpStatus(), [400, 401, 403, 404, 422], true)]);
        } catch (Throwable) {
            return GatewayBillResult::failure('Stripe test checkout is temporarily unavailable. Please retry; your payment reference is retained.');
        }
    }

    /** @return array<string, mixed> */
    public function checkout(string $sessionId): array
    {
        if (! str_starts_with($sessionId, 'cs_test_')) {
            throw new PaymentException('A Stripe test Checkout Session is required.');
        }
        try {
            $session = $this->client()->checkout->sessions->retrieve($sessionId, ['expand' => ['payment_intent.latest_charge']])->toArray();
            $this->assertTestObject($session);
            $intent = $session['payment_intent'] ?? null;
            if (is_string($intent)) {
                $intent = $this->client()->paymentIntents->retrieve($intent)->toArray();
            }
            if (is_array($intent)) {
                $this->assertTestObject($intent);
            }
            $safe = $this->safeSession($session);
            if (is_array($intent['latest_charge'] ?? null)) {
                $this->assertTestObject($intent['latest_charge']);
                $safe['provider_paid_at'] = $intent['latest_charge']['created'] ?? null;
            }
            $safe['payment_intent'] = is_array($intent) ? array_intersect_key($intent, array_flip([
                'id', 'object', 'livemode', 'status', 'amount', 'amount_received', 'currency', 'created', 'metadata',
            ])) : null;

            return $safe;
        } catch (PaymentException $exception) {
            throw $exception;
        } catch (Throwable) {
            throw new PaymentException('Stripe test status could not be verified. Retry reconciliation.');
        }
    }

    public function getBillStatus(string $billId): GatewayBillResult
    {
        try {
            $session = $this->checkout($billId);
            $intent = $session['payment_intent'];
            $paid = ($session['payment_status'] ?? null) === 'paid' && ($intent['status'] ?? null) === 'succeeded';

            return new GatewayBillResult(successful: true, url: $session['url'] ?? '',
                state: $paid ? 'paid' : ($session['status'] ?? 'open'), isPaid: $paid,
                paidAmountCents: (int) ($intent['amount_received'] ?? 0), rawResponse: $session,
                checkoutSessionId: $billId, paymentIntentId: $intent['id'] ?? null);
        } catch (PaymentException $exception) {
            return GatewayBillResult::failure($exception->getMessage());
        }
    }

    public function expireCheckout(string $sessionId): void
    {
        try {
            $session = $this->client()->checkout->sessions->expire($sessionId, [], ['idempotency_key' => 'expire:'.$sessionId])->toArray();
            $this->assertTestObject($session);
            if (($session['id'] ?? null) !== $sessionId || ($session['status'] ?? null) !== 'expired') {
                throw new PaymentException('Stripe checkout expiration was not confirmed. Retry verification.');
            }
        } catch (PaymentException $exception) {
            throw $exception;
        } catch (Throwable) {
            throw new PaymentException('Stripe checkout expiration could not be verified. Retry reconciliation.');
        }
    }

    public function verifiedEvent(Request $request): Event
    {
        if (app()->isProduction()) {
            throw new PaymentException('Stripe test webhooks are disabled in production.');
        }

        $secret = (string) config('payment.gateways.stripe.webhook_secret');
        if (config('payment.gateways.stripe.mode') !== 'test' || ! str_starts_with($secret, 'whsec_')) {
            throw new PaymentException('Stripe test webhook is not configured.');
        }
        $event = Webhook::constructEvent($request->getContent(), (string) $request->header('Stripe-Signature'), $secret,
            (int) config('payment.gateways.stripe.webhook_tolerance', 300));
        $this->assertTestObject($event->toArray());
        $object = $event->data->object->toArray();
        if (array_key_exists('livemode', $object) && $object['livemode'] !== false) {
            throw new PaymentException('Stripe live events are not accepted.');
        }

        return $event;
    }

    public function verifyWebhookSignature(Request $request): bool
    {
        try {
            $this->verifiedEvent($request);

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    public function verifyRedirectSignature(Request $request): bool
    {
        return false;
    }

    public function parseWebhookPayload(Request $request): WebhookPayload
    {
        $event = $this->verifiedEvent($request);
        $object = $event->data->object;

        return new WebhookPayload(billId: '', isPaid: false, state: (string) $event->type,
            amountCents: (int) ($object->amount_total ?? 0), paidAmountCents: 0, paidAt: null,
            collectionId: null, signature: null, raw: ['event_id' => $event->id, 'object_id' => $object->id]);
    }

    /** @return array<string, mixed> */
    public function createRefund(Refund $refund): array
    {
        try {
            $payment = $refund->payment;
            if ($payment->provider !== 'stripe' || $payment->environment !== 'test' || ! $payment->payment_intent_id) {
                throw new PaymentException('Only a verified Stripe test payment can be refunded through Stripe.');
            }
            $intent = $this->client()->paymentIntents->retrieve($payment->payment_intent_id)->toArray();
            $this->assertTestObject($intent);
            if (($intent['status'] ?? null) !== 'succeeded' || strtoupper((string) ($intent['currency'] ?? '')) !== $payment->currency
                || ($intent['amount_received'] ?? null) !== $payment->paid_amount_cents) {
                throw new PaymentException('The Stripe refund requires matching verified settlement and currency. Finance review is required.');
            }
            $result = $this->client()->refunds->create([
                'payment_intent' => $payment->payment_intent_id, 'amount' => $refund->amount_cents,
                'reason' => 'requested_by_customer', 'metadata' => ['refund_reference' => $refund->reference],
            ], ['idempotency_key' => $refund->idempotency_key])->toArray();

            return $this->safeRefund($result);
        } catch (PaymentException $exception) {
            throw $exception;
        } catch (Throwable) {
            throw new PaymentException('Stripe test refund could not be verified. Retry this same refund reference.');
        }
    }

    /** @return array<string, mixed> */
    public function refund(string $refundId): array
    {
        try {
            $refund = $this->client()->refunds->retrieve($refundId)->toArray();
            $intent = $this->client()->paymentIntents->retrieve((string) $refund['payment_intent'])->toArray();
            $this->assertTestObject($intent);
            $safe = $this->safeRefund($refund);
            $safe['payment_metadata'] = array_intersect_key($intent['metadata'] ?? [], array_flip(['attempt_reference', 'payment_reference', 'registration_reference']));

            return $safe;
        } catch (PaymentException $exception) {
            throw $exception;
        } catch (Throwable) {
            throw new PaymentException('Stripe test refund status could not be verified. Retry reconciliation.');
        }
    }

    /** @param array<string, mixed> $refund
     * @return array<string, mixed>
     */
    protected function safeRefund(array $refund): array
    {
        if (array_key_exists('livemode', $refund) && $refund['livemode'] !== false) {
            throw new PaymentException('Live refunds are not accepted.');
        }

        $safe = array_intersect_key($refund, array_flip(['id', 'amount', 'currency', 'payment_intent', 'status', 'created']));
        $safe['metadata'] = array_intersect_key($refund['metadata'] ?? [], ['refund_reference' => true]);

        return $safe;
    }

    /** @param array<string, mixed> $session
     * @return array<string, mixed>
     */
    protected function safeSession(array $session): array
    {
        return array_intersect_key($session, array_flip([
            'id', 'object', 'livemode', 'mode', 'status', 'payment_status', 'amount_total', 'currency',
            'payment_intent', 'metadata', 'client_reference_id', 'created', 'expires_at', 'url',
        ]));
    }
}
