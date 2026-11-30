<?php

namespace App\Console\Commands;

use App\Models\Registration;
use App\Services\BookingService;
use Illuminate\Console\Command;

class SimulatePaymentCommand extends Command
{
    protected $signature = 'payment:simulate {reference : The registration reference, e.g. REG-01...}';

    protected $description = 'Simulate payment receipt for a registration in local development/testing.';

    public function handle(): int
    {
        if (app()->isProduction()) {
            $this->error('Simulated payments are disabled in APP_ENV=production.');

            return self::FAILURE;
        }

        $reference = (string) $this->argument('reference');
        $registration = Registration::where('reference', $reference)->first();

        if (! $registration) {
            $this->error("Registration [{$reference}] not found.");

            return self::FAILURE;
        }

        BookingService::simulatePayment($registration);
        $this->info("Simulated payment completed for registration [{$reference}]. Status is now confirmed.");

        return self::SUCCESS;
    }
}
