<?php

namespace Tests\Feature;

use App\Enums\RegistrationStatus;
use App\Enums\StaffRole;
use App\Exceptions\BookingException;
use App\Exceptions\PaymentException;
use App\Filament\Resources\Registrations\Pages\ViewRegistration;
use App\Models\Registration;
use App\Services\BookingService;
use App\Services\Payment\BillplzGateway;
use App\Services\Payment\PaymentService;
use App\Services\Payment\StripeGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class ProductionReadinessHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function withProductionEnvironment(callable $callback): void
    {
        $original = $this->app['env'];
        $this->app->detectEnvironment(fn (): string => 'production');

        try {
            $callback();
        } finally {
            $this->app->detectEnvironment(fn () => $original);
        }
    }

    public function test_production_blocks_stripe_test_and_simulated_checkout_even_if_enabled(): void
    {
        $this->withProductionEnvironment(function (): void {
            config([
                'payment.external_payments_enabled' => true,
                'payment.live_enabled' => false,
                'payment.default' => 'stripe',
                'payment.gateways.stripe.mode' => 'test',
                'payment.gateways.stripe.key' => 'pk_test_synthetic_fixture_123456',
                'payment.gateways.stripe.secret' => 'sk_test_synthetic_fixture_123456',
                'payment.gateways.stripe.webhook_secret' => 'whsec_synthetic_fixture_123456',
                'payment.gateways.simulated.enabled' => true,
            ]);

            $this->assertFalse(app(StripeGateway::class)->isConfigured());
            $this->assertFalse(PaymentService::isCheckoutAvailable('stripe'));
            $this->assertFalse(PaymentService::isCheckoutAvailable('simulated'));
            $this->assertFalse(PaymentService::isCheckoutAvailable('fake'));

            try {
                app(StripeGateway::class)->verifiedEvent(Request::create('/payments/stripe/webhook', 'POST'));
                $this->fail('Stripe test webhook verification must be refused in production.');
            } catch (PaymentException $exception) {
                $this->assertStringContainsString('disabled in production', $exception->getMessage());
            }
        });
    }

    public function test_production_requires_live_enabled_flag_for_billplz_checkout_and_gateway(): void
    {
        $this->withProductionEnvironment(function (): void {
            config([
                'payment.external_payments_enabled' => true,
                'payment.live_enabled' => false,
                'payment.strict_mode' => true,
                'payment.default' => 'billplz',
                'payment.gateways.billplz.mode' => 'sandbox',
                'payment.gateways.billplz.api_key' => 'synthetic_api_key',
                'payment.gateways.billplz.collection_id' => 'synthetic_collection',
                'payment.gateways.billplz.x_signature_key' => 'synthetic_sig_key',
            ]);

            $this->assertFalse(PaymentService::isCheckoutAvailable('billplz'));

            config(['payment.gateways.billplz.mode' => 'live']);
            $this->assertFalse(PaymentService::isCheckoutAvailable('billplz'));

            try {
                new BillplzGateway;
                $this->fail('Billplz live mode must require PAYMENT_LIVE_ENABLED=true.');
            } catch (RuntimeException $exception) {
                $this->assertStringContainsString('PAYMENT_LIVE_ENABLED=true', $exception->getMessage());
            }

            config(['payment.live_enabled' => true]);
            $this->assertTrue(PaymentService::isCheckoutAvailable('billplz'));
            $this->assertSame('production', (new BillplzGateway)->getEnvironment());
        });
    }

    public function test_production_blocks_simulated_payment_service_command_and_filament_action(): void
    {
        $registration = Registration::factory()->create([
            'status' => RegistrationStatus::AwaitingPayment,
            'total_cents' => 35000,
        ]);

        $this->withProductionEnvironment(function () use ($registration): void {
            config(['training.payment_mode' => 'simulated']);

            try {
                BookingService::simulatePayment($registration);
                $this->fail('BookingService::simulatePayment must refuse in production.');
            } catch (BookingException $exception) {
                $this->assertStringContainsString('disabled in production', $exception->getMessage());
            }

            $this->artisan('payment:simulate', ['reference' => $registration->reference])
                ->assertFailed();

            $this->assertSame(RegistrationStatus::AwaitingPayment, $registration->fresh()->status);

            $this->actingAs($this->staff(StaffRole::SuperAdministrator));
            Livewire::test(ViewRegistration::class, ['record' => $registration->getKey()])
                ->assertActionHidden('simulate_payment');
        });
    }

    public function test_production_hsts_and_no_store_headers_protect_participant_pages(): void
    {
        $registration = Registration::factory()->create(['status' => RegistrationStatus::AwaitingPayment]);

        $this->withProductionEnvironment(function () use ($registration): void {
            config(['security.trusted_proxies' => ['127.0.0.1']]);

            $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
                ->withHeader('X-Forwarded-Proto', 'https')
                ->withSession(['registration_confirmed_'.$registration->reference => true])
                ->get(route('payments.checkout', $registration->reference))
                ->assertOk()
                ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains')
                ->assertHeader('Cache-Control', 'no-store, private')
                ->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
                ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

            $this->get(route('registration.status'))
                ->assertOk()
                ->assertHeader('Cache-Control', 'no-store, private');

            $this->get(route('certificates.my'))
                ->assertOk()
                ->assertHeader('Cache-Control', 'no-store, private');
        });
    }

    public function test_cors_config_is_restrictive_and_health_and_privacy_mail_copy_are_accurate(): void
    {
        $this->assertSame([], config('cors.paths'));
        $this->assertNotContains('*', config('cors.allowed_origins'));
        $this->assertFalse(config('cors.supports_credentials'));

        $this->get('/up')->assertOk();

        config(['mail.default' => 'log']);
        $this->get(route('information', 'privacy'))
            ->assertOk()
            ->assertSee('Automated email delivery is currently unavailable.');

        config(['mail.default' => 'smtp']);
        $this->get(route('information', 'privacy'))
            ->assertOk()
            ->assertSee('Transactional email notifications are sent to the address provided during registration.')
            ->assertDontSee('Automated email delivery is currently unavailable.');
    }
}
