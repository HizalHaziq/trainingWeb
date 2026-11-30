<?php

namespace App\Services\Payment;

use App\Contracts\PaymentGatewayInterface;
use App\Enums\PaymentAttemptStatus;
use App\Enums\PaymentStatus;
use App\Enums\ReconciliationStatus;
use App\Models\AuditLog;
use App\Models\Payment;
use App\Models\PaymentAttempt;
use App\Models\PaymentWebhookEvent;
use App\Models\Registration;
use App\Models\TrainingSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentWebhookService
{
    /** @return array{status: int, message: string} */
    public static function processStripeCallback(Request $request): array
    {
        return app(StripeWebhookService::class)->process($request);
    }

    public static function processCallback(Request $request, ?PaymentGatewayInterface $gateway = null): array
    {
        $gateway = $gateway ?? PaymentGatewayManager::gateway('billplz');
        $rawBody = $request->getContent();
        $allData = $request->all();

        $billId = (string) ($allData['id'] ?? '');

        // 1. Audit log webhook event
        $event = PaymentWebhookEvent::create([
            'provider' => $gateway->getProviderName(),
            'provider_bill_id' => $billId,
            'event_type' => 'bill.callback',
            'payload' => $allData,
            'raw_body' => $rawBody,
            'signature' => $allData['x_signature'] ?? null,
            'signature_valid' => false,
            'processed' => false,
            'ip_address' => $request->ip(),
        ]);

        // 2. Cryptographic signature verification
        $signatureValid = $gateway->verifyWebhookSignature($request);
        $event->update(['signature_valid' => $signatureValid]);

        if (! $signatureValid) {
            Log::warning('Payment webhook rejected: invalid X-Signature', [
                'provider' => $gateway->getProviderName(),
                'bill_id' => $billId,
                'ip' => $request->ip(),
            ]);

            $event->update(['processing_error' => 'Invalid cryptographic signature']);

            return [
                'status' => 401,
                'message' => 'Invalid signature verification.',
            ];
        }

        // 3. Parse payload
        $payload = $gateway->parseWebhookPayload($request);

        // Verify collection ID if configured
        $configuredCollection = config('payment.gateways.billplz.collection_id');
        if (! empty($configuredCollection) && $payload->collectionId !== $configuredCollection) {
            Log::warning('Payment webhook collection mismatch', [
                'expected' => $configuredCollection,
                'received' => $payload->collectionId,
                'bill_id' => $payload->billId,
            ]);
            $event->update(['processing_error' => 'Collection ID mismatch: '.$payload->collectionId]);

            return [
                'status' => 422,
                'message' => 'Invalid collection ID.',
            ];
        }

        // 4. Match attempt and registration
        /** @var PaymentAttempt|null $attempt */
        $attempt = PaymentAttempt::where('provider', $gateway->getProviderName())->where('bill_id', $payload->billId)->latest()->first();

        /** @var Payment|null $payment */
        $payment = null;

        if ($attempt !== null) {
            $payment = $attempt->payment;
            $registration = $attempt->registration;
        } else {
            $payment = Payment::where('provider', $gateway->getProviderName())->where('provider_bill_id', $payload->billId)->first();
            $registration = $payment?->registration;
        }

        if ($registration === null) {
            Log::warning('Payment webhook received for unknown bill ID', ['bill_id' => $payload->billId]);
            $event->update(['processing_error' => 'No matching registration found for bill ID: '.$payload->billId]);

            return [
                'status' => 404,
                'message' => 'Registration not found for the given bill.',
            ];
        }

        // Idempotency: If already settled and matched, return success immediately
        if ($payment !== null && $payment->status === PaymentStatus::Succeeded) {
            $event->update(['processed' => true]);

            return [
                'status' => 200,
                'message' => 'Callback already processed and settled.',
            ];
        }

        // 5. Transactional state processing with database locking
        $isMismatch = false;

        try {
            DB::transaction(function () use ($payload, $registration, $attempt, &$payment, &$isMismatch) {
                /** @var TrainingSession $session */
                $session = TrainingSession::where('id', $registration->training_session_id)->lockForUpdate()->firstOrFail();

                /** @var Registration $reg */
                $reg = Registration::where('id', $registration->id)->lockForUpdate()->firstOrFail();

                if ($payment === null) {
                    throw new \LogicException('Missing payment for verified provider bill.');
                }
                $payment = Payment::whereKey($payment->id)->where('registration_id', $reg->id)->lockForUpdate()->firstOrFail();
                if (in_array($payment->status, [PaymentStatus::Succeeded, PaymentStatus::Refunded], true)) {
                    return;
                }

                // If unpaid or due
                if (! $payload->isPaid || $payload->state !== 'paid') {
                    if ($attempt) {
                        $attempt->update([
                            'status' => PaymentAttemptStatus::Failed,
                            'error_message' => 'Payment marked unpaid or due by gateway.',
                        ]);
                    }

                    $payment->update([
                        'status' => PaymentStatus::Failed,
                        'failure_reason' => 'Payment incomplete at gateway (state: '.$payload->state.').',
                    ]);

                    AuditLog::create([
                        'event' => 'payment.failed',
                        'subject_type' => Payment::class,
                        'subject_id' => $payment->id,
                        'metadata' => [
                            'bill_id' => $payload->billId,
                            'registration' => $reg->reference,
                            'state' => $payload->state,
                        ],
                    ]);

                    return;
                }

                $outcome = PaymentService::recordVerifiedBill($payment, $payload->paidAmountCents, $payload->billId, $payload->transactionId);
                $isMismatch = $outcome === ReconciliationStatus::Mismatched;
            }, 5);

            if ($isMismatch) {
                $event->update(['processed' => true, 'processing_error' => 'Amount mismatch']);

                return [
                    'status' => 422,
                    'message' => 'Payment amount mismatch. Flagged for review.',
                ];
            }

            $event->update(['processed' => true]);

            return [
                'status' => 200,
                'message' => 'Payment settled and registration confirmed successfully.',
            ];
        } catch (\Throwable $e) {
            Log::error('Payment webhook processing error', [
                'exception' => get_class($e),
                'message' => $e->getMessage(),
                'bill_id' => $payload->billId,
            ]);

            $event->update([
                'processed' => false,
                'processing_error' => $e->getMessage(),
            ]);

            return [
                'status' => 500,
                'message' => 'Internal error during payment webhook processing.',
            ];
        }
    }
}
