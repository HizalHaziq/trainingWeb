<?php

namespace Tests\Feature;

use App\Models\Participant;
use App\Models\PaymentAttempt;
use App\Models\Registration;
use App\Models\SeatReservation;
use App\Models\TrainingSession;
use App\Services\Payment\PaymentGatewayManager;
use App\Services\Payment\PaymentService;
use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Mockery;
use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;
use Stripe\HttpClient\CurlClient;
use Tests\TestCase;

abstract class StripeTestCase extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected array $stripeResponses = [];

    protected array $stripeRequests = [];

    protected array $sessions = [];

    protected function setUp(): void
    {
        parent::setUp();
        config(['payment.default' => 'stripe', 'payment.external_payments_enabled' => true,
            'payment.gateways.stripe.mode' => 'test', 'payment.gateways.stripe.secret' => 'sk_test_automated_fixture_only',
            'payment.gateways.stripe.key' => 'pk_test_automated_fixture_only',
            'payment.gateways.stripe.webhook_secret' => 'whsec_automated_fixture_only']);
        PaymentGatewayManager::setGateway(null);
        Http::preventStrayRequests();
        $client = Mockery::mock(ClientInterface::class);
        $client->shouldReceive('request')->andReturnUsing(function (string $method, string $url, array $headers, array $params): array {
            $path = parse_url($url, PHP_URL_PATH);
            $this->stripeRequests[] = ['method' => $method, 'path' => $path, 'params' => $params,
                'headers' => array_values(array_filter($headers, fn (string $header): bool => str_starts_with($header, 'Idempotency-Key:') || str_starts_with($header, 'Stripe-Version:')))];
            $response = $this->stripeResponses[strtolower($method).' '.$path] ?? throw new \LogicException('Unexpected Stripe API request: '.$method.' '.$path);
            $body = $response instanceof Closure ? $response($params) : $response;
            $status = $body['_status'] ?? 200;
            unset($body['_status']);

            return [json_encode($body, JSON_THROW_ON_ERROR), $status, ['request-id' => 'req_automated_fixture']];
        });
        ApiRequestor::setHttpClient($client);
    }

    protected function tearDown(): void
    {
        ApiRequestor::setHttpClient(new CurlClient);
        PaymentGatewayManager::setGateway(null);
        parent::tearDown();
    }

    protected function stripeResponse(string $method, string $path, array|Closure $body): void
    {
        $this->stripeResponses[strtolower($method).' '.$path] = $body;
    }

    protected function registration(int $seats = 1, int $capacity = 10): Registration
    {
        $session = TrainingSession::factory()->create(['status' => 'scheduled', 'capacity' => $capacity,
            'starts_at' => now()->addDays(10), 'ends_at' => now()->addDays(10)->addHours(8), 'registration_deadline' => now()->addDays(5)]);
        $registration = Registration::factory()->for($session, 'session')->create([
            'status' => 'awaiting_payment', 'seat_count' => $seats, 'total_cents' => $seats * 25000,
            'currency' => 'MYR', 'reservation_expires_at' => now()->addMinutes(15),
        ]);
        foreach (Participant::factory()->count($seats)->create() as $participant) {
            $registration->registrationParticipants()->create(['participant_id' => $participant->id, 'fee_cents' => 25000]);
        }
        SeatReservation::create(['registration_id' => $registration->id, 'training_session_id' => $session->id,
            'seat_count' => $seats, 'status' => 'held', 'expires_at' => $registration->reservation_expires_at]);

        return $registration;
    }

    protected function checkout(?Registration $registration = null): PaymentAttempt
    {
        Storage::fake('local');
        $this->stripeResponse('post', '/v1/checkout/sessions', function (array $params): array {
            $id = 'cs_test_'.$params['client_reference_id'];
            $amount = array_sum(array_map(fn (array $item): int => $item['quantity'] * $item['price_data']['unit_amount'], $params['line_items']));
            $this->sessions[$id] = ['id' => $id, 'object' => 'checkout.session', 'livemode' => false, 'mode' => 'payment',
                'status' => 'open', 'payment_status' => 'unpaid', 'amount_total' => $amount, 'currency' => 'myr',
                'metadata' => $params['metadata'], 'client_reference_id' => $params['client_reference_id'],
                'payment_intent' => null, 'created' => now()->timestamp, 'expires_at' => $params['expires_at'],
                'url' => 'https://checkout.stripe.com/c/pay/'.$id];
            $this->stripeResponse('get', '/v1/checkout/sessions/'.$id, fn (): array => $this->sessions[$id]);
            $this->stripeResponse('post', '/v1/checkout/sessions/'.$id.'/expire', function () use ($id): array {
                $this->sessions[$id]['status'] = 'expired';

                return $this->sessions[$id];
            });

            return $this->sessions[$id];
        });

        return PaymentService::initiateCheckout($registration ?? $this->registration(), '127.0.0.1');
    }

    protected function paidCheckout(PaymentAttempt $attempt): array
    {
        $id = $attempt->checkout_session_id;
        $intent = ['id' => 'pi_'.$attempt->id, 'object' => 'payment_intent', 'livemode' => false, 'status' => 'succeeded',
            'amount' => $attempt->amount_cents, 'amount_received' => $attempt->amount_cents, 'currency' => 'myr',
            'metadata' => $this->sessions[$id]['metadata'], 'created' => now()->timestamp,
            'latest_charge' => ['id' => 'ch_'.$attempt->id, 'object' => 'charge', 'livemode' => false, 'created' => now()->timestamp]];
        $this->sessions[$id] = array_merge($this->sessions[$id], ['status' => 'complete', 'payment_status' => 'paid', 'payment_intent' => $intent]);
        $this->stripeResponse('get', '/v1/payment_intents/'.$intent['id'], $intent);

        return $this->sessions[$id];
    }

    protected function webhook(string $type, array $object, string $id = 'evt_automated_fixture', bool $live = false, ?int $signatureTime = null): TestResponse
    {
        $body = json_encode(['id' => $id, 'object' => 'event', 'livemode' => $live, 'created' => now()->timestamp,
            'type' => $type, 'data' => ['object' => $object]], JSON_THROW_ON_ERROR);
        $timestamp = $signatureTime ?? time();
        $signature = hash_hmac('sha256', $timestamp.'.'.$body, config('payment.gateways.stripe.webhook_secret'));

        return $this->call('POST', route('payments.stripe.webhook'), [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_STRIPE_SIGNATURE' => 't='.$timestamp.',v1='.$signature,
        ], $body);
    }
}
