<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Enums\ReconciliationStatus;
use App\Enums\RegistrationStatus;
use App\Enums\ReservationStatus;
use App\Filament\Widgets\FinanceOverview;
use App\Models\Payment;
use App\Models\Receipt;
use App\Models\SeatReservation;
use App\Services\BookingService;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

/**
 * Stage 2C (AUD-011): Local Stripe TEST integration contract + admin financial separation checks.
 * Uses StripeTestCase mocked SDK & locally signed webhook payloads (NOT genuine hosted Stripe checkout).
 */
class Stage2cStripeAndReadinessTest extends StripeTestCase
{
    public function test_local_stripe_journey_settles_confirms_receipt_and_separates_test_revenue_from_live_revenue(): void
    {
        Mail::fake();
        $registration = $this->registration(seats: 2, capacity: 10);
        $attempt = $this->checkout($registration);
        $paid = $this->paidCheckout($attempt);

        $this->webhook('checkout.session.completed', $paid, 'evt_s2c_journey_1')->assertOk();

        $registration->refresh();
        $payment = $registration->latestPayment;

        $this->assertSame(RegistrationStatus::Confirmed, $registration->status);
        $this->assertSame(ReservationStatus::Committed, SeatReservation::where('registration_id', $registration->id)->firstOrFail()->status);
        $this->assertSame(PaymentStatus::Succeeded, $payment->status);
        $this->assertSame('stripe', $payment->provider);
        $this->assertSame('test', $payment->environment);
        $this->assertSame(ReconciliationStatus::Matched, $payment->reconciliation_status);
        $this->assertSame(50000, $payment->paid_amount_cents);

        $receipt = Receipt::where('payment_id', $payment->id)->first();
        $this->assertNotNull($receipt);
        Storage::disk('local')->assertExists($receipt->file_path);

        // Duplicate webhook is strictly idempotent: 200 OK, no second payment or receipt
        $this->webhook('checkout.session.completed', $paid, 'evt_s2c_journey_1')->assertOk();
        $this->assertSame(1, Receipt::where('payment_id', $payment->id)->count());

        // FinanceOverview widget must NEVER report Stripe test settlements under Confirmed live revenue
        $this->actingAs($this->staff());
        $widget = new class extends FinanceOverview
        {
            public function exposedStats(): array
            {
                return $this->getStats();
            }
        };
        $stats = collect($widget->exposedStats())->keyBy(fn ($s) => $s->getLabel());
        $this->assertSame('MYR 500.00', $stats['Stripe test settlements']->getValue());
        $this->assertSame('MYR 0.00', $stats['Confirmed live revenue']->getValue());
    }

    public function test_simulated_and_stripe_test_settlements_never_pollute_confirmed_live_revenue(): void
    {
        $reg = $this->registration();
        BookingService::simulatePayment($reg);

        $this->assertSame('simulated', Payment::where('registration_id', $reg->id)->firstOrFail()->provider);

        $this->actingAs($this->staff());
        $widget = new class extends FinanceOverview
        {
            public function exposedStats(): array
            {
                return $this->getStats();
            }
        };
        $stats = collect($widget->exposedStats())->keyBy(fn ($s) => $s->getLabel());
        $this->assertSame('MYR 0.00', $stats['Confirmed live revenue']->getValue());
    }
}
