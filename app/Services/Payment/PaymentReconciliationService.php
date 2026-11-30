<?php

namespace App\Services\Payment;

use App\Contracts\PaymentGatewayInterface;
use App\Enums\PaymentStatus;
use App\Enums\ReconciliationStatus;
use App\Models\AuditLog;
use App\Models\Payment;
use App\Models\Registration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentReconciliationService
{
    /**
     * Run reconciliation across all unreconciled or pending payments.
     */
    public static function reconcileAll(?PaymentGatewayInterface $gateway = null, ?int $paymentId = null): array
    {
        $gateway = $gateway ?? PaymentGatewayManager::gateway('billplz');

        $results = [
            'total_inspected' => 0,
            'matched' => 0,
            'mismatched' => 0,
            'missing_callbacks_synced' => 0,
            'overcapacity_flagged' => 0,
            'duplicate_bills_detected' => 0,
            'provider_errors' => 0,
        ];

        // 1. Inspect payments with provider_bill_id
        $payments = Payment::with(['registration', 'attempts'])
            ->where(fn ($query) => $query->whereNotNull('provider_bill_id')->orWhereNotNull('checkout_session_id'))
            ->when($paymentId !== null, fn ($query) => $query->whereKey($paymentId))
            ->get();

        foreach ($payments as $payment) {
            $results['total_inspected']++;

            if ($payment->provider === 'stripe') {
                try {
                    $before = $payment->status;
                    $payment = app(StripePaymentService::class)->reconcile($payment);
                    if ($payment->reconciliation_status === ReconciliationStatus::Mismatched) {
                        $results['mismatched']++;
                    } elseif ($payment->registration?->resolution_required) {
                        $results['overcapacity_flagged']++;
                    } elseif ($payment->status === PaymentStatus::Succeeded) {
                        $results['matched']++;
                    }
                    if ($before !== PaymentStatus::Succeeded && $payment->status === PaymentStatus::Succeeded) {
                        $results['missing_callbacks_synced']++;
                    }
                } catch (\Throwable) {
                    $results['provider_errors']++;
                    $payment->update(['reconciliation_status' => ReconciliationStatus::Flagged,
                        'failure_reason' => 'Stripe test state could not be verified. Retry reconciliation.']);
                }

                continue;
            }

            $providerGateway = $payment->provider === 'billplz' ? $gateway : PaymentGatewayManager::gateway($payment->provider);
            $billResult = $providerGateway->getBillStatus($payment->provider_bill_id);
            if (! $billResult->successful) {
                $results['provider_errors']++;

                continue;
            }

            $raw = $billResult->rawResponse;
            $gatewayPaid = filter_var($raw['paid'] ?? false, FILTER_VALIDATE_BOOLEAN) && ($raw['state'] ?? 'paid') === 'paid';
            $actualPaid = (int) ($raw['paid_amount'] ?? 0);
            if (($raw['id'] ?? null) !== $payment->provider_bill_id) {
                $results['provider_errors']++;

                continue;
            }
            if ($gatewayPaid && ! in_array($payment->status, [PaymentStatus::Succeeded, PaymentStatus::Refunded], true)) {
                $outcome = PaymentService::recordVerifiedBill($payment, $actualPaid, $payment->provider_bill_id);
                $results['missing_callbacks_synced']++;
                $results[match ($outcome) {
                    ReconciliationStatus::Matched => 'matched',
                    ReconciliationStatus::Mismatched => 'mismatched',
                    default => 'overcapacity_flagged',
                }]++;

                continue;
            }
            if (in_array($payment->reconciliation_status, [ReconciliationStatus::Flagged, ReconciliationStatus::Mismatched, ReconciliationStatus::RequiresResolution], true)) {
                continue;
            }

            // Check amount mismatch
            if ($payment->status === PaymentStatus::Succeeded && ($payment->paid_amount_cents !== $payment->amount_cents || ! $gatewayPaid || $actualPaid !== $payment->paid_amount_cents)) {
                $payment->update([
                    'reconciliation_status' => ReconciliationStatus::Mismatched,
                    'reconciled_at' => now(),
                ]);
                $results['mismatched']++;

                continue;
            }

            // Check if registration requires resolution
            if ($payment->registration && $payment->registration->requiresResolution()) {
                $payment->update([
                    'reconciliation_status' => ReconciliationStatus::RequiresResolution,
                    'reconciled_at' => now(),
                ]);
                $results['overcapacity_flagged']++;

                continue;
            }

            // Mark matched
            if ($payment->status === PaymentStatus::Succeeded && $gatewayPaid) {
                $payment->update([
                    'reconciliation_status' => ReconciliationStatus::Matched,
                    'reconciled_at' => now(),
                ]);
                $results['matched']++;
            }
        }

        // 2. Detect duplicate provider bill IDs
        $duplicates = Payment::select('provider_bill_id', DB::raw('count(*) as count'))
            ->whereNotNull('provider_bill_id')
            ->where('provider_bill_id', '!=', '')
            ->groupBy('provider_bill_id')
            ->having('count', '>', 1)
            ->get();

        $results['duplicate_bills_detected'] = $duplicates->count();
        if ($results['duplicate_bills_detected'] > 0) {
            Log::warning('Duplicate bill IDs detected in database during reconciliation', [
                'bill_ids' => $duplicates->pluck('provider_bill_id')->toArray(),
            ]);
        }

        AuditLog::create([
            'event' => 'payments.reconciliation_completed',
            'metadata' => $results,
        ]);

        return $results;
    }
}
