<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Exceptions\BookingException;
use App\Exceptions\PaymentException;
use App\Models\PaymentAttempt;
use App\Models\PaymentTransaction;
use App\Models\Receipt;
use App\Services\BookingService;
use App\Services\Payment\PaymentService;

class PostAuditPaymentDecisionTest extends StripeTestCase
{
    public function test_verified_callback_cannot_be_overridden_by_an_earlier_stale_admin_decision(): void
    {
        $registration = $this->registration();
        $attempt = $this->checkout($registration);
        $stale = $registration->fresh();
        $this->webhook('checkout.session.completed', $this->paidCheckout($attempt))->assertOk();
        try {
            BookingService::reject($stale, $this->staff(), 'Reviewed before callback completed');
            $this->fail('A stale administrative decision overrode a verified payment.');
        } catch (BookingException) {
            $this->assertSame(RegistrationStatus::Confirmed, $registration->fresh()->status);
            $this->assertSame(PaymentStatus::Succeeded, $attempt->payment->fresh()->status);
            $this->assertSame(1, Receipt::where('registration_id', $registration->id)->count());
        }
    }

    public function test_paid_callback_after_rejection_preserves_terminal_state_and_replay_idempotency(): void
    {
        $registration = $this->registration();
        $attempt = $this->checkout($registration);
        BookingService::reject($registration->fresh(), $this->staff(), 'Rejected before callback');
        $checkout = $this->paidCheckout($attempt);
        $this->webhook('checkout.session.completed', $checkout, 'evt_stage1_first')->assertOk();
        $this->webhook('checkout.session.completed', $checkout, 'evt_stage1_replay')->assertOk();
        $this->assertSame(RegistrationStatus::Rejected, $registration->fresh()->status);
        $this->assertTrue($registration->fresh()->resolution_required);
        $this->assertSame(PaymentStatus::Succeeded, $attempt->payment->fresh()->status);
        $this->assertSame(1, PaymentTransaction::where('payment_id', $attempt->payment_id)->count());
        $this->assertSame(1, Receipt::where('registration_id', $registration->id)->count());
    }

    public function test_stale_payment_initiation_cannot_extend_a_rejected_booking(): void
    {
        $registration = $this->registration();
        $stale = $registration->fresh();
        BookingService::reject($registration, $this->staff(), 'Rejected before checkout');
        try {
            PaymentService::initiatePayment($stale, '127.0.0.1');
            $this->fail('Checkout was initiated for a rejected booking.');
        } catch (PaymentException) {
            $this->assertSame(RegistrationStatus::Rejected, $registration->fresh()->status);
            $this->assertNull($registration->fresh()->reservation_expires_at);
            $this->assertSame(0, PaymentAttempt::where('registration_id', $registration->id)->count());
        }
    }
}
