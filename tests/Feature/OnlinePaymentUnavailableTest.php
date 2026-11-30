<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Exceptions\PaymentException;
use App\Mail\PaymentFailedMail;
use App\Mail\PendingPaymentInstructionsMail;
use App\Models\Payment;
use App\Models\PaymentAttempt;
use App\Models\Registration;
use App\Models\Training;
use App\Models\TrainingSession;
use App\Services\BookingService;
use App\Services\Payment\PaymentService;
use App\Services\Payment\StripeCheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Mockery;
use PHPUnit\Framework\Attributes\TestWith;
use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;
use Stripe\HttpClient\CurlClient;
use Tests\TestCase;

class OnlinePaymentUnavailableTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private const MESSAGE = 'Online payment is currently unavailable. You can still view your registration and payment status. Please contact the training team if you need assistance.';

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $client = Mockery::mock(ClientInterface::class);
        $client->shouldNotReceive('request');
        ApiRequestor::setHttpClient($client);
        config(['payment.gateways.stripe.secret' => '', 'payment.gateways.stripe.key' => '']);
    }

    protected function tearDown(): void
    {
        ApiRequestor::setHttpClient(new CurlClient);
        parent::tearDown();
    }

    #[TestWith([false, 'stripe'])]
    #[TestWith([false, 'billplz'])]
    #[TestWith([false, 'simulated'])]
    #[TestWith([true, 'stripe'])]
    public function test_unavailable_checkout_hides_action_and_refuses_post_without_changing_records(bool $enabled, string $provider): void
    {
        config(['payment.external_payments_enabled' => $enabled, 'payment.default' => $provider]);
        $registration = Registration::factory()->create(['status' => 'awaiting_payment', 'total_cents' => 25000]);
        $payment = Payment::factory()->for($registration)->create(['provider' => $provider]);
        $beforeRegistration = $registration->fresh()->getAttributes();
        $beforePayment = $payment->fresh()->getAttributes();
        $this->withSession(['registration_confirmed_'.$registration->reference => true]);
        $url = route('payments.checkout', $registration->reference);

        $this->get($url)->assertOk()->assertSee(self::MESSAGE)
            ->assertDontSee('Continue to payment')->assertDontSee('Secure Checkout via');
        $this->from($url)->post(route('payments.initiate', $registration->reference))
            ->assertRedirect($url)->assertSessionHas('error', self::MESSAGE);

        $this->assertSame($beforeRegistration, $registration->fresh()->getAttributes());
        $this->assertSame($beforePayment, $payment->fresh()->getAttributes());
        $this->assertDatabaseCount('payment_attempts', 0);
        $this->assertDatabaseCount('receipts', 0);
        $this->assertStringContainsString('Online payment is currently unavailable.', (new PendingPaymentInstructionsMail($registration))->render());
        $failedMail = (new PaymentFailedMail($payment))->render();
        $this->assertStringContainsString('Online payment is currently unavailable.', $failedMail);
        $this->assertStringNotContainsString('Retry Payment', $failedMail);
        Http::assertNothingSent();
    }

    #[TestWith(['initiatePayment'])]
    #[TestWith(['initiateCheckout'])]
    public function test_service_entry_points_refuse_disabled_payments_before_creating_attempts(string $method): void
    {
        config(['payment.default' => 'billplz', 'payment.external_payments_enabled' => false]);
        $registration = Registration::factory()->create(['status' => 'awaiting_payment']);

        try {
            PaymentService::$method($registration, '127.0.0.1');
            $this->fail('Disabled payment must be refused.');
        } catch (PaymentException $exception) {
            $this->assertSame(self::MESSAGE, $exception->getMessage());
        }

        $this->assertDatabaseCount('payment_attempts', 0);
        $this->assertDatabaseCount('payments', 0);
        Http::assertNothingSent();
    }

    public function test_existing_checkout_link_cannot_be_reused_after_disable(): void
    {
        config(['payment.default' => 'stripe', 'payment.external_payments_enabled' => false]);
        $registration = Registration::factory()->create(['status' => 'awaiting_payment']);
        $payment = Payment::factory()->for($registration)->create(['provider' => 'stripe']);
        $attempt = PaymentAttempt::create([
            'registration_id' => $registration->id, 'payment_id' => $payment->id,
            'reference' => 'ATT-FICTIONAL-DISABLED', 'provider' => 'stripe',
            'amount_cents' => $payment->amount_cents, 'currency' => 'MYR', 'status' => 'pending',
            'bill_url' => 'https://checkout.example.test/fictional', 'checkout_session_id' => 'cs_test_existing_fixture',
            'expires_at' => now()->addMinutes(10),
        ]);
        $before = $attempt->fresh()->getAttributes();

        try {
            PaymentService::createGatewayBill($attempt);
            $this->fail('A saved link must not bypass the disabled gate.');
        } catch (PaymentException $exception) {
            $this->assertSame(self::MESSAGE, $exception->getMessage());
        }

        $this->assertSame($before, $attempt->fresh()->getAttributes());
        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
    }

    public function test_direct_stripe_checkout_refuses_missing_credentials_with_friendly_message(): void
    {
        config(['payment.default' => 'stripe', 'payment.external_payments_enabled' => true]);
        $registration = Registration::factory()->create(['status' => 'awaiting_payment']);

        $this->expectException(PaymentException::class);
        $this->expectExceptionMessage(self::MESSAGE);
        app(StripeCheckoutService::class)->initiate($registration, '127.0.0.1');
    }

    public function test_disabled_checkout_preserves_registration_as_unpaid_and_displays_confirmation(): void
    {
        config(['payment.default' => 'stripe', 'payment.external_payments_enabled' => false]);
        $training = Training::factory()->create(['status' => 'published', 'fee_cents' => 25000]);
        $session = TrainingSession::factory()->for($training)->create(['status' => 'scheduled', 'capacity' => 10,
            'starts_at' => now()->addDays(10), 'ends_at' => now()->addDays(10)->addHours(4),
            'registration_deadline' => now()->addDays(5)]);

        $registration = BookingService::book(['session_id' => $session->id, 'sponsorship' => 'self',
            'terms_accepted' => true, 'participants' => [['full_name' => 'Fictional UAT Participant',
                'email' => 'fictional-payment-disabled@example.test', 'phone' => '+60123456789']]]);

        $this->assertSame(RegistrationStatus::AwaitingPayment, $registration->status);
        $this->assertSame(PaymentStatus::Pending, $registration->latestPayment->status);
        $this->assertDatabaseHas('seat_reservations', ['registration_id' => $registration->id, 'status' => 'held']);
        $this->assertDatabaseCount('payment_attempts', 0);
        $this->assertDatabaseCount('receipts', 0);
        $this->withSession(['registration_confirmed_'.$registration->reference => true])
            ->get(route('trainings.registration-confirmation', $registration->reference))
            ->assertOk()->assertSee('Online payment is currently unavailable.')
            ->assertSee('Awaiting payment')->assertSee('View payment details');
        Http::assertNothingSent();
    }

    public function test_unverified_customer_cannot_access_payment_records_while_disabled(): void
    {
        config(['payment.external_payments_enabled' => false]);
        $registration = Registration::factory()->create();

        $this->get(route('payments.checkout', $registration->reference))->assertRedirect(route('registration.status'));
        $this->post(route('payments.initiate', $registration->reference))->assertRedirect(route('registration.status'));
    }
}
