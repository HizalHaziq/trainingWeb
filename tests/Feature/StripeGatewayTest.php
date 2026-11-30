<?php

namespace Tests\Feature;

use App\DTOs\Payment\BillCreationRequest;
use App\Services\Payment\StripeGateway;
use PHPUnit\Framework\Attributes\DataProvider;

class StripeGatewayTest extends StripeTestCase
{
    protected function bill(int $amount = 50000, string $currency = 'MYR', int $quantity = 3): BillCreationRequest
    {
        return new BillCreationRequest(email: 'private-person@example.test', name: 'Private person', amountCents: $amount,
            callbackUrl: '', description: 'Synthetic training programme', redirectUrl: 'http://127.0.0.1:8000/success',
            reference1: 'REG-FIXTURE', reference2: 'ATT-FIXTURE', paymentReference: 'PAY-FIXTURE',
            currency: $currency, quantity: $quantity, cancelUrl: 'http://127.0.0.1:8000/cancel');
    }

    public static function unsafeConfiguration(): array
    {
        return [['secret', ''], ['secret', 'sk_live_fixture'], ['secret', 'rk_live_fixture'],
            ['secret', 'invalid'], ['key', 'pk_live_fixture'], ['mode', 'live']];
    }

    #[DataProvider('unsafeConfiguration')]
    public function test_missing_or_unsafe_configuration_is_rejected_before_network_access(string $key, string $value): void
    {
        config(['payment.gateways.stripe.'.$key => $value]);
        $result = app(StripeGateway::class)->createBill($this->bill());
        $this->assertFalse($result->successful);
        $this->assertEmpty($this->stripeRequests);
    }

    public static function invalidAmounts(): array
    {
        return [[199, 'MYR', 1], [200, 'USD', 1], [100000000, 'MYR', 1], [500, 'MYR', 0]];
    }

    #[DataProvider('invalidAmounts')]
    public function test_invalid_amount_currency_or_quantity_never_reaches_stripe(int $amount, string $currency, int $quantity): void
    {
        $result = app(StripeGateway::class)->createBill($this->bill($amount, $currency, $quantity));
        $this->assertFalse($result->successful);
        $this->assertEmpty($this->stripeRequests);
    }

    public function test_official_sdk_creates_exact_myr_card_checkout_with_idempotency_and_no_private_metadata(): void
    {
        $this->freezeTime();
        $this->stripeResponse('post', '/v1/checkout/sessions', [
            'id' => 'cs_test_fixture', 'object' => 'checkout.session', 'livemode' => false,
            'url' => 'https://checkout.stripe.com/c/pay/cs_test_fixture', 'created' => now()->timestamp,
            'expires_at' => now()->addMinutes(31)->timestamp,
        ]);
        $result = app(StripeGateway::class)->createBill($this->bill());
        $this->assertTrue($result->successful);
        $request = $this->stripeRequests[0];
        $this->assertSame('payment', $request['params']['mode']);
        $this->assertArrayNotHasKey('payment_method_types', $request['params']);
        $this->assertSame(3, array_sum(array_column($request['params']['line_items'], 'quantity')));
        $this->assertSame(16666, $request['params']['line_items'][0]['price_data']['unit_amount']);
        $this->assertSame(16667, $request['params']['line_items'][1]['price_data']['unit_amount']);
        $this->assertSame('myr', $request['params']['line_items'][0]['price_data']['currency']);
        $this->assertSame(now()->addMinutes(31)->timestamp, $request['params']['expires_at']);
        $this->assertContains('Idempotency-Key: checkout:ATT-FIXTURE', $request['headers']);
        $this->assertSame(['registration_reference', 'attempt_reference', 'payment_reference'], array_keys($request['params']['metadata']));
        $this->assertSame($request['params']['metadata'], $request['params']['payment_intent_data']['metadata']);
        $this->assertStringNotContainsString('private-person', json_encode($request['params']));
        $this->assertNull($result->billId);
        $this->assertSame('cs_test_fixture', $result->checkoutSessionId);
    }

    public function test_invalid_test_key_error_does_not_disclose_provider_credentials(): void
    {
        $this->stripeResponse('post', '/v1/checkout/sessions', ['_status' => 401,
            'error' => ['type' => 'invalid_request_error', 'message' => 'Invalid API Key: sk_test_automated_fixture_only']]);
        $result = app(StripeGateway::class)->createBill($this->bill());
        $this->assertFalse($result->successful);
        $this->assertStringNotContainsString('sk_test_', $result->errorMessage);
        $this->assertCount(1, $this->stripeRequests);
    }

    public function test_live_checkout_response_and_untrusted_redirect_url_are_rejected(): void
    {
        foreach ([['livemode' => true, 'url' => 'https://checkout.stripe.com/c/pay/cs_test_fixture'],
            ['livemode' => false, 'url' => 'https://checkout.stripe.com.example.test/phish']] as $overrides) {
            $this->stripeResponse('post', '/v1/checkout/sessions', array_merge([
                'id' => 'cs_test_fixture', 'object' => 'checkout.session', 'created' => now()->timestamp,
                'expires_at' => now()->addMinutes(31)->timestamp,
            ], $overrides));
            $this->assertFalse(app(StripeGateway::class)->createBill($this->bill())->successful);
        }
    }

    public function test_live_payment_intent_is_rejected_even_inside_a_test_checkout(): void
    {
        $attempt = $this->checkout();
        $this->paidCheckout($attempt);
        $this->sessions[$attempt->checkout_session_id]['payment_intent']['livemode'] = true;
        $result = app(StripeGateway::class)->getBillStatus($attempt->checkout_session_id);
        $this->assertFalse($result->successful);
        $this->assertSame('pending', $attempt->payment->fresh()->status->value);
    }
}
