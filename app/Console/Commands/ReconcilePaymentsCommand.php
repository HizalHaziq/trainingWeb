<?php

namespace App\Console\Commands;

use App\Services\Payment\PaymentReconciliationService;
use Illuminate\Console\Command;

class ReconcilePaymentsCommand extends Command
{
    protected $signature = 'payments:reconcile';

    protected $description = 'Reconcile internal payment records against provider gateway statuses.';

    public function handle(): int
    {
        $this->info('Starting payment reconciliation process...');

        $results = PaymentReconciliationService::reconcileAll();

        $this->table(
            ['Metric', 'Count'],
            [
                ['Total Payments Inspected', $results['total_inspected']],
                ['Matched / Settled', $results['matched']],
                ['Mismatched Records', $results['mismatched']],
                ['Missing Callbacks Synchronized', $results['missing_callbacks_synced']],
                ['Flagged for Staff Resolution', $results['overcapacity_flagged']],
                ['Duplicate Gateway Bills Detected', $results['duplicate_bills_detected']],
                ['Provider Checks Needing Retry', $results['provider_errors']],
            ]
        );

        if ($results['provider_errors'] > 0) {
            $this->warn('Some provider checks could not be verified. Retry flagged payments; no success was assumed.');

            return self::FAILURE;
        }

        $this->info('Reconciliation completed successfully.');

        return self::SUCCESS;
    }
}
