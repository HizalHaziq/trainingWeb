<?php

namespace App\Services\Payment;

use App\Enums\PaymentAttemptStatus;
use App\Enums\PaymentStatus;
use App\Enums\ReconciliationStatus;
use App\Enums\RegistrationStatus;
use App\Enums\ReservationStatus;
use App\Enums\SessionStatus;
use App\Exceptions\PaymentException;
use App\Models\AuditLog;
use App\Models\Payment;
use App\Models\PaymentAttempt;
use App\Models\PaymentTransaction;
use App\Models\Registration;
use App\Models\RegistrationStatusHistory;
use App\Models\SeatReservation;
use App\Models\TrainingSession;
use App\Models\User;
use App\Notifications\StripePaymentReviewNotification;
use App\Services\NotificationService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class StripePaymentService
{
    /**
     * Apply authoritative Stripe state through the existing booking and financial models.
     *
     * @param  array<string, mixed>  $checkout
     */
    public function apply(PaymentAttempt $attempt, array $checkout, ?string $eventId = null, ?int $eventCreated = null): Payment
    {
        $gateway = app(StripeGateway::class);
        $gateway->assertTestObject($checkout);
        if ($attempt->provider !== 'stripe' || $attempt->environment !== 'test'
            || ($checkout['id'] ?? null) !== $attempt->checkout_session_id || ($checkout['mode'] ?? null) !== 'payment') {
            throw new PaymentException('Stripe checkout identity does not match this test payment attempt.');
        }
        $intent = $checkout['payment_intent'] ?? null;
        if (is_array($intent)) {
            $gateway->assertTestObject($intent);
        }

        return DB::transaction(function () use ($attempt, $checkout, $intent, $eventId, $eventCreated): Payment {
            $session = TrainingSession::whereKey($attempt->registration->training_session_id)->lockForUpdate()->firstOrFail();
            $registration = Registration::whereKey($attempt->registration_id)->lockForUpdate()->firstOrFail();
            $attempt = PaymentAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();
            $payment = Payment::whereKey($attempt->payment_id)->lockForUpdate()->firstOrFail();
            if ($payment->provider !== 'stripe' || $payment->environment !== 'test') {
                throw new PaymentException('Stripe cannot alter a historical payment from another provider or environment.');
            }
            $paid = ($checkout['payment_status'] ?? null) === 'paid' && ($intent['status'] ?? null) === 'succeeded';
            if (! $paid) {
                if (in_array($payment->status, [PaymentStatus::Succeeded, PaymentStatus::Refunded], true)) {
                    return $payment;
                }
                $previousStatus = $payment->status;
                $expired = ($checkout['status'] ?? null) === 'expired';
                $failed = ! empty($intent) && in_array($intent['status'] ?? null, ['requires_payment_method', 'canceled'], true);
                $nextStatus = $expired ? PaymentStatus::Cancelled : ($failed ? PaymentStatus::Failed : PaymentStatus::Pending);
                $attempt->update([
                    'payment_intent_id' => $intent['id'] ?? $attempt->payment_intent_id,
                    'status' => $expired ? PaymentAttemptStatus::Expired : PaymentAttemptStatus::Pending,
                    'error_message' => $failed ? 'The test payment was not completed. You may retry an active checkout.' : null,
                ]);
                $payment->update(['payment_intent_id' => $intent['id'] ?? $payment->payment_intent_id,
                    'status' => $nextStatus,
                    'failure_reason' => $expired ? 'Stripe checkout expired.' : ($failed ? 'Test card payment was not completed.' : null),
                    'provider_updated_at' => now(), 'reconciled_at' => now()]);

                if ($nextStatus === PaymentStatus::Failed && $previousStatus !== PaymentStatus::Failed) {
                    DB::afterCommit(fn () => NotificationService::sendPaymentFailed($payment->fresh()));
                }

                return $payment;
            }
            if (in_array($payment->status, [PaymentStatus::Succeeded, PaymentStatus::Refunded], true)
                && $payment->payment_intent_id === $intent['id']) {
                return $payment;
            }
            $references = ['registration_reference' => $registration->reference,
                'attempt_reference' => $attempt->reference, 'payment_reference' => $payment->reference];
            $correlated = ($checkout['client_reference_id'] ?? null) === $attempt->reference;
            foreach ($references as $key => $value) {
                $correlated = $correlated && ($checkout['metadata'][$key] ?? null) === $value && ($intent['metadata'][$key] ?? null) === $value;
            }
            $received = (int) ($intent['amount_received'] ?? 0);
            $currency = strtoupper((string) ($intent['currency'] ?? ''));
            $matches = $correlated && $currency === $attempt->currency && strtoupper((string) ($checkout['currency'] ?? '')) === $attempt->currency
                && $received === $attempt->amount_cents && ($intent['amount'] ?? null) === $attempt->amount_cents
                && ($checkout['amount_total'] ?? null) === $attempt->amount_cents
                && $payment->amount_cents === $attempt->amount_cents && $registration->total_cents === $attempt->amount_cents;
            $duplicatePayment = in_array($payment->status, [PaymentStatus::Succeeded, PaymentStatus::Refunded], true);
            if ($duplicatePayment) {
                $payment = Payment::create(['registration_id' => $registration->id, 'provider' => 'stripe', 'environment' => 'test',
                    'amount_cents' => $attempt->amount_cents, 'currency' => $attempt->currency, 'status' => PaymentStatus::Pending]);
                $attempt->update(['payment_id' => $payment->id]);
            }
            $otherSeats = (int) $session->registrations()->whereKeyNot($registration->id)
                ->occupyingSeats()->lockForUpdate()->pluck('seat_count')->sum();
            $eligibleStatus = in_array($registration->status, [RegistrationStatus::Pending, RegistrationStatus::AwaitingPayment], true);
            $invoice = $registration->requiresCompanyApproval() ? $registration->companyInvoice : null;
            $invoiceEligible = ! $registration->requiresCompanyApproval() || (
                $invoice?->status === 'issued'
                && $invoice->total_cents === $attempt->amount_cents
                && $invoice->currency === $attempt->currency
            );
            $available = $session->capacity - $otherSeats >= $registration->seat_count;
            $sessionAvailable = in_array($session->status, [SessionStatus::Open, SessionStatus::Scheduled], true) && $session->starts_at->isFuture();
            $review = ! $matches || ! $available || ! $eligibleStatus || ! $sessionAvailable || ! $invoiceEligible || $duplicatePayment || $registration->resolution_required;
            $reason = ! $matches ? 'Stripe amount, currency or reference mismatch.'
                : ($duplicatePayment ? 'An additional successful Stripe payment needs review.'
                    : (! $available ? 'Stripe payment received without available seat capacity.'
                        : (! $invoiceEligible ? 'Stripe payment does not match an open company invoice.'
                            : (! $eligibleStatus || ! $sessionAvailable ? 'Stripe payment received after registration or session became unavailable.' : 'Existing manual review requires staff resolution.'))));
            $paidAt = CarbonImmutable::createFromTimestampUTC((int) ($checkout['provider_paid_at'] ?? $eventCreated ?? now()->timestamp));
            $payment->update([
                'status' => PaymentStatus::Succeeded, 'paid_amount_cents' => $received, 'paid_at' => $paidAt,
                'checkout_session_id' => $duplicatePayment ? null : $checkout['id'], 'payment_intent_id' => $intent['id'],
                'provider_transaction_id' => $intent['id'], 'payment_method' => 'card',
                'reconciliation_status' => ! $matches ? ReconciliationStatus::Mismatched : ($review ? ReconciliationStatus::RequiresResolution : ReconciliationStatus::Matched),
                'reconciled_at' => now(), 'provider_updated_at' => now(), 'failure_reason' => $review ? $reason : null,
                'metadata' => array_merge($payment->metadata ?? [], ['stripe_event_id' => $eventId,
                    'received_currency' => $currency, 'reference_matched' => $correlated]),
            ]);
            $attempt->update(['status' => PaymentAttemptStatus::Paid, 'payment_intent_id' => $intent['id'], 'completed_at' => $paidAt]);
            PaymentTransaction::firstOrCreate(['provider' => 'stripe', 'provider_event_id' => 'payment_intent:'.$intent['id']], [
                'payment_id' => $payment->id, 'type' => 'payment.succeeded', 'amount_cents' => $received,
                'currency' => $currency, 'payload_hash' => hash('sha256', json_encode($checkout, JSON_THROW_ON_ERROR)), 'processed_at' => now(),
            ]);
            if ($review) {
                $registration->update(['resolution_required' => true, 'resolution_reason' => $reason]);
                $this->notifyReview($payment);
            } else {
                if ($invoice) {
                    CompanyInvoiceService::markPaid($invoice, $payment);
                }
                $from = $registration->status->value;
                $registration->update(['status' => RegistrationStatus::Confirmed, 'reservation_expires_at' => null]);
                SeatReservation::updateOrCreate(['registration_id' => $registration->id], [
                    'training_session_id' => $session->id, 'seat_count' => $registration->seat_count,
                    'status' => ReservationStatus::Committed, 'expires_at' => null, 'committed_at' => now(),
                ]);
                RegistrationStatusHistory::create(['registration_id' => $registration->id, 'from_status' => $from,
                    'to_status' => RegistrationStatus::Confirmed->value, 'reason' => 'Verified Stripe test payment '.$intent['id']]);
                DB::afterCommit(function () use ($registration, $payment): void {
                    NotificationService::sendRegistrationConfirmed($registration);
                    NotificationService::sendPaymentReceived($payment);
                    if ($registration->requiresCompanyApproval()) {
                        NotificationService::sendCompanySettlementNotices($registration);
                    }
                });
            }
            if ($matches) {
                ReceiptService::generateReceipt($payment);
            }
            AuditLog::create(['event' => $review ? 'payment.stripe_requires_resolution' : 'payment.stripe_settled',
                'subject_type' => Payment::class, 'subject_id' => $payment->id,
                'metadata' => ['checkout_session_id' => $checkout['id'], 'payment_intent_id' => $intent['id'], 'event_id' => $eventId, 'environment' => 'test']]);

            return $payment;
        }, 5);
    }

    public function reconcile(Payment $payment): Payment
    {
        foreach ($payment->attempts()->whereNotNull('checkout_session_id')->get() as $attempt) {
            $checkout = app(StripeGateway::class)->checkout($attempt->checkout_session_id);
            $this->apply($attempt, $checkout);
        }
        foreach ($payment->refunds()->whereNotNull('provider_refund_id')->get() as $refund) {
            RefundService::reconcileStripeRefund($refund);
        }
        foreach (array_keys($payment->metadata['unmatched_stripe_refunds'] ?? []) as $refundId) {
            RefundService::applyStripeRefund(app(StripeGateway::class)->refund($refundId));
        }

        return $payment->fresh();
    }

    public function notifyReview(Payment $payment): void
    {
        DB::afterCommit(function () use ($payment): void {
            foreach (User::permission('payments.reconcile')->where('is_active', true)->whereNotNull('email_verified_at')->get() as $staff) {
                $staff->notify(new StripePaymentReviewNotification($payment->id, $payment->reference));
            }
        });
    }
}
