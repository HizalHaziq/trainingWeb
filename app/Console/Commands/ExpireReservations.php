<?php

namespace App\Console\Commands;

use App\Services\BookingService;
use App\Services\Payment\StripeCheckoutService;
use Illuminate\Console\Command;

class ExpireReservations extends Command
{
    protected $signature = 'reservations:expire';

    protected $description = 'Automatically release and cancel expired seat reservations.';

    public function handle(): int
    {
        $count = BookingService::expireHeldReservations();
        $this->info("Expired {$count} seat reservation(s).");
        $stripeCount = app(StripeCheckoutService::class)->expireStaleSessions();
        $this->info("Expired or reconciled {$stripeCount} stale Stripe test checkout(s).");

        return self::SUCCESS;
    }
}
