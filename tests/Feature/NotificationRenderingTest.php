<?php

namespace Tests\Feature;

use App\Mail\PaymentFailedMail;
use App\Mail\PendingPaymentInstructionsMail;
use App\Mail\RegistrationCancelledMail;
use App\Mail\RegistrationConfirmedMail;
use App\Mail\RegistrationReceivedMail;
use App\Mail\RegistrationRejectedMail;
use App\Mail\RegistrationStatusVerificationMail;
use App\Mail\SessionCancelledOrPostponedMail;
use App\Models\Payment;
use App\Models\Registration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class NotificationRenderingTest extends TestCase
{
    use RefreshDatabase;

    public static function notificationTypes(): array
    {
        return [['received'], ['confirmed'], ['cancelled'], ['rejected'], ['pending'], ['verification'], ['session']];
    }

    #[DataProvider('notificationTypes')]
    public function test_notifications_render_the_shared_layout_and_escape_recipient_data(string $type): void
    {
        $registration = Registration::factory()->create();
        $name = '<script>alert("recipient")</script>';
        $mail = match ($type) {
            'received' => new RegistrationReceivedMail($registration, $name),
            'confirmed' => new RegistrationConfirmedMail($registration, $name),
            'cancelled' => new RegistrationCancelledMail($registration, 'Synthetic reason', $name),
            'rejected' => new RegistrationRejectedMail($registration, 'Synthetic reason', $name),
            'pending' => new PendingPaymentInstructionsMail($registration, $name),
            'verification' => new RegistrationStatusVerificationMail('synthetic@example.test', 'http://localhost/registration/status/verify?token=synthetic'),
            'session' => new SessionCancelledOrPostponedMail($registration->session, 'Synthetic reason', $name),
        };
        $html = $mail->render();
        $this->assertStringContainsString('MIROS Training Portal', $html);
        $this->assertStringContainsString('automated notification', $html);
        $this->assertStringNotContainsString($name, $html);
    }

    #[TestWith([false, 'sandbox'])]
    #[TestWith([true, 'simulated'])]
    #[TestWith([false, 'simulated'])]
    public function test_pending_payment_email_explains_unavailable_online_payment(bool $externalPayments, string $mode): void
    {
        config(['payment.external_payments_enabled' => $externalPayments, 'payment.mode' => $mode]);
        $registration = Registration::factory()->create();

        $mail = new PendingPaymentInstructionsMail($registration, 'Synthetic Participant');

        $mail->assertSeeInHtml('Online payment is currently unavailable.')
            ->assertDontSeeInHtml('live payments are simulated')
            ->assertSeeInHtml($registration->reference);
    }

    public function test_pending_payment_email_uses_record_guidance_when_external_payment_is_enabled_without_dispatch(): void
    {
        config(['payment.external_payments_enabled' => true, 'payment.mode' => 'sandbox', 'payment.default' => 'stripe',
            'payment.gateways.stripe.key' => '', 'payment.gateways.stripe.secret' => 'sk_test_email_render_fixture']);
        $registration = Registration::factory()->create();

        $mail = new PendingPaymentInstructionsMail($registration, 'Synthetic Participant');

        $mail->assertSeeInHtml('Review the payment instructions in your registration record before proceeding.')
            ->assertDontSeeInHtml('Online payment is currently unavailable.');
    }

    #[TestWith([false, 'sandbox'])]
    #[TestWith([true, 'simulated'])]
    #[TestWith([false, 'simulated'])]
    public function test_failed_payment_email_omits_checkout_when_online_payment_is_unavailable(bool $externalPayments, string $mode): void
    {
        config(['payment.external_payments_enabled' => $externalPayments, 'payment.mode' => $mode]);
        $payment = Payment::factory()->create();

        $mail = new PaymentFailedMail($payment, 'Synthetic Participant');

        $mail->assertSeeInHtml('Online payment is currently unavailable.')
            ->assertSeeInHtml('Track Registration')
            ->assertDontSeeInHtml('Retry Payment')
            ->assertDontSeeInHtml(route('payments.checkout', ['reference' => $payment->registration->reference]), false);
    }

    public function test_failed_payment_email_retains_checkout_for_enabled_external_payment_without_dispatch(): void
    {
        config(['payment.external_payments_enabled' => true, 'payment.mode' => 'sandbox', 'payment.default' => 'stripe',
            'payment.gateways.stripe.key' => '', 'payment.gateways.stripe.secret' => 'sk_test_email_render_fixture']);
        $payment = Payment::factory()->create();

        $mail = new PaymentFailedMail($payment, 'Synthetic Participant');

        $mail->assertSeeInHtml('Retry Payment')
            ->assertSeeInHtml(route('payments.checkout', ['reference' => $payment->registration->reference]), false)
            ->assertDontSeeInHtml('Online payment is currently unavailable.');
    }
}
