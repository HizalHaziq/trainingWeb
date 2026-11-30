<?php

namespace App\Services\Payment;

use App\Enums\PaymentStatus;
use App\Enums\ReconciliationStatus;
use App\Enums\RefundStatus;
use App\Exceptions\PaymentException;
use App\Models\AuditLog;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class RefundService
{
    /**
     * Create and validate a refund request for a settled payment.
     */
    public static function requestRefund(
        Payment $payment,
        int $amountCents,
        string $reason,
        User $staffUser,
        ?string $bankCode = null,
        ?string $bankAccount = null,
        ?string $payeeName = null
    ): Refund {
        Gate::forUser($staffUser)->authorize('refunds.manage');
        if ($payment->status !== PaymentStatus::Succeeded) {
            throw new PaymentException('Only successfully settled payments can be refunded.');
        }

        if ($amountCents <= 0) {
            throw new PaymentException('Refund amount must be greater than zero.');
        }

        return DB::transaction(function () use ($payment, $amountCents, $reason, $staffUser, $bankCode, $bankAccount, $payeeName) {
            $payment = Payment::where('id', $payment->id)->lockForUpdate()->firstOrFail();
            if ($payment->status !== PaymentStatus::Succeeded) {
                throw new PaymentException('Only successfully settled payments can be refunded.');
            }

            $settledAmount = $payment->paid_amount_cents ?: $payment->amount_cents;
            $alreadyRefunded = (int) $payment->refunds()
                ->whereIn('status', [RefundStatus::Approved, RefundStatus::Succeeded])
                ->sum('amount_cents');
            $alreadyRefunded += (int) collect($payment->metadata['unmatched_stripe_refunds'] ?? [])
                ->whereIn('status', ['succeeded', 'pending', 'requires_action'])->sum('amount');

            if ($alreadyRefunded + $amountCents > $settledAmount) {
                $maxAvailable = max(0, $settledAmount - $alreadyRefunded);
                $formattedMax = number_format($maxAvailable / 100, 2);
                throw new PaymentException("Total refunds cannot exceed settled payment amount. Maximum refundable: RM {$formattedMax}.");
            }

            $refund = Refund::create([
                'payment_id' => $payment->id,
                'authorized_by' => $staffUser->id,
                'reference' => 'REF-'.Str::upper((string) Str::ulid()),
                'idempotency_key' => (string) Str::uuid(),
                'amount_cents' => $amountCents,
                'status' => RefundStatus::Approved,
                'reason' => $reason,
                'bank_code' => $bankCode,
                'bank_account_number' => $bankAccount,
                'payee_name' => $payeeName,
            ]);

            AuditLog::create([
                'user_id' => $staffUser->id,
                'event' => 'refund.approved',
                'subject_type' => Refund::class,
                'subject_id' => $refund->id,
                'metadata' => [
                    'payment_reference' => $payment->reference,
                    'amount_cents' => $amountCents,
                    'reason' => $reason,
                ],
            ]);

            return $refund;
        }, 5);
    }

    /**
     * Record the manual disbursement or gateway completion of a refund.
     */
    public static function markDisbursed(Refund $refund, User $staffUser, ?string $providerRefundId = null, ?string $notes = null): Refund
    {
        Gate::forUser($staffUser)->authorize('refunds.manage');
        if ($refund->payment->provider === 'stripe') {
            throw new PaymentException('Stripe refunds must be verified through Stripe, not marked manually.');
        }

        return DB::transaction(function () use ($refund, $staffUser, $providerRefundId, $notes) {
            $refund = Refund::where('id', $refund->id)->lockForUpdate()->firstOrFail();
            $payment = Payment::where('id', $refund->payment_id)->lockForUpdate()->firstOrFail();

            $refund->update([
                'status' => RefundStatus::Succeeded,
                'disbursed_at' => now(),
                'disbursed_by' => $staffUser->id,
                'provider_refund_id' => $providerRefundId,
                'staff_notes' => $notes,
            ]);

            // Check if payment is now fully refunded
            $settledAmount = $payment->paid_amount_cents ?: $payment->amount_cents;
            $totalSucceededRefunds = (int) $payment->refunds()
                ->where('status', RefundStatus::Succeeded)
                ->sum('amount_cents');

            if ($totalSucceededRefunds >= $settledAmount) {
                $payment->update([
                    'status' => PaymentStatus::Refunded,
                ]);
            }

            AuditLog::create([
                'user_id' => $staffUser->id,
                'event' => 'refund.disbursed',
                'subject_type' => Refund::class,
                'subject_id' => $refund->id,
                'metadata' => [
                    'reference' => $refund->reference,
                    'amount_cents' => $refund->amount_cents,
                    'provider_refund_id' => $providerRefundId,
                ],
            ]);

            DB::afterCommit(function () use ($refund) {
                NotificationService::sendRefundProcessed($refund);
            });

            return $refund;
        }, 5);
    }

    public static function executeStripeRefund(Refund $refund, User $staffUser): Refund
    {
        Gate::forUser($staffUser)->authorize('refunds.manage');

        try {
            return Cache::lock('stripe-refund:'.$refund->id, 180)->block(5, function () use ($refund): Refund {
                $refund = $refund->fresh('payment');
                if ($refund->payment->provider !== 'stripe' || $refund->payment->environment !== 'test') {
                    throw new PaymentException('Only Stripe test refunds are supported.');
                }
                if ($refund->provider_refund_id) {
                    return self::reconcileStripeRefund($refund);
                }
                if ($refund->status !== RefundStatus::Approved || $refund->payment->status !== PaymentStatus::Succeeded) {
                    throw new PaymentException('Only approved refunds against settled payments can be submitted.');
                }
                $data = app(StripeGateway::class)->createRefund($refund);

                return self::applyStripeRefund($data) ?? throw new PaymentException('The provider refund requires manual review.');
            });
        } catch (LockTimeoutException) {
            throw new PaymentException('This refund is already being processed. Refresh its status before retrying.');
        }
    }

    public static function reconcileStripeRefund(Refund $refund): Refund
    {
        return self::applyStripeRefund(app(StripeGateway::class)->refund($refund->provider_refund_id)) ?? throw new PaymentException('The provider refund requires manual review.');
    }

    /** @param array<string, mixed> $data */
    public static function applyStripeRefund(array $data): ?Refund
    {
        return DB::transaction(function () use ($data): ?Refund {
            $payment = Payment::where('provider', 'stripe')->where('environment', 'test')
                ->where('payment_intent_id', $data['payment_intent'])->lockForUpdate()->firstOrFail();
            if ($payment->paid_amount_cents <= 0 || ! in_array($payment->status, [PaymentStatus::Succeeded, PaymentStatus::Refunded], true)) {
                throw new PaymentException('Verify the original Stripe settlement before applying a refund.');
            }
            $refund = Refund::where('payment_id', $payment->id)->where(function ($query) use ($data): void {
                $query->where('provider_refund_id', $data['id']);
                if (! empty($data['metadata']['refund_reference'])) {
                    $query->orWhere('reference', $data['metadata']['refund_reference']);
                }
            })->lockForUpdate()->first();
            if (strtoupper((string) $data['currency']) !== $payment->currency || $data['amount'] <= 0
                || ($refund && $refund->amount_cents !== (int) $data['amount'])) {
                throw new PaymentException('Stripe refund amount or currency does not match the approved request.');
            }
            if (! $refund) {
                if (! empty($data['metadata']['refund_reference'])) {
                    throw new PaymentException('Stripe refund reference does not match a local approved request.');
                }
                $metadata = $payment->metadata ?? [];
                $changed = ($metadata['unmatched_stripe_refunds'][$data['id']] ?? null) !== $data;
                $metadata['unmatched_stripe_refunds'][$data['id']] = $data;
                $externalTotal = collect($metadata['unmatched_stripe_refunds'])->where('status', 'succeeded')->sum('amount');
                $internalTotal = (int) $payment->refunds()->where('status', RefundStatus::Succeeded)->sum('amount_cents');
                $payment->update(['metadata' => $metadata, 'reconciliation_status' => ReconciliationStatus::RequiresResolution,
                    'status' => $externalTotal + $internalTotal >= $payment->paid_amount_cents ? PaymentStatus::Refunded : PaymentStatus::Succeeded,
                    'failure_reason' => 'A Stripe refund outside the local approval workflow needs finance review.']);
                $payment->registration->update(['resolution_required' => true, 'resolution_reason' => 'External Stripe test refund requires finance review.']);
                if ($changed) {
                    AuditLog::create(['event' => 'refund.stripe_external_review', 'subject_type' => Payment::class, 'subject_id' => $payment->id,
                        'metadata' => ['refund_id' => $data['id'], 'amount_cents' => $data['amount'], 'provider_status' => $data['status']]]);
                    app(StripePaymentService::class)->notifyReview($payment);
                }

                return null;
            }
            $status = match ($data['status']) {
                'succeeded' => RefundStatus::Succeeded,
                'failed', 'canceled' => RefundStatus::Failed,
                default => RefundStatus::Approved,
            };
            $changed = $refund->status !== $status || $refund->provider_status !== $data['status'];
            $refund->update(['provider_refund_id' => $data['id'], 'status' => $status,
                'provider_status' => $data['status'], 'provider_updated_at' => now(),
                'disbursed_at' => $status === RefundStatus::Succeeded ? ($refund->disbursed_at ?? now()) : null]);
            $refunded = (int) $payment->refunds()->where('status', RefundStatus::Succeeded)->sum('amount_cents');
            $payment->update(['status' => $refunded >= $payment->paid_amount_cents ? PaymentStatus::Refunded : PaymentStatus::Succeeded]);
            if ($changed) {
                AuditLog::create(['event' => 'refund.stripe_verified', 'subject_type' => Refund::class, 'subject_id' => $refund->id,
                    'metadata' => ['provider_refund_id' => $data['id'], 'provider_status' => $data['status'], 'environment' => 'test']]);
                if ($status === RefundStatus::Succeeded) {
                    DB::afterCommit(fn () => NotificationService::sendRefundProcessed($refund));
                }
            }

            return $refund;
        }, 5);
    }
}
