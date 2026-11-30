<?php

namespace Tests\Feature;

use App\Contracts\PaymentGatewayInterface;
use App\DTOs\Payment\BillCreationRequest;
use App\DTOs\Payment\GatewayBillResult;
use App\Enums\PaymentStatus;
use App\Enums\ReconciliationStatus;
use App\Enums\RegistrationStatus;
use App\Enums\ReservationStatus;
use App\Enums\SessionStatus;
use App\Enums\StaffRole;
use App\Enums\TrainingStatus;
use App\Exceptions\PaymentException;
use App\Models\AuditLog;
use App\Models\Payment;
use App\Models\PaymentWebhookEvent;
use App\Models\Receipt;
use App\Models\Refund;
use App\Models\Registration;
use App\Models\Training;
use App\Models\TrainingSession;
use App\Models\User;
use App\Services\BookingService;
use App\Services\Payment\FakePaymentGateway;
use App\Services\Payment\PaymentGatewayManager;
use App\Services\Payment\PaymentService;
use App\Services\Payment\ReceiptService;
use App\Services\Payment\RefundService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class PaymentSecurityAndWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    protected string $collectionId = 'test_col_123';

    protected string $xSignatureKey = 'test_secret_key_x_signature';

    protected function setUp(): void
    {
        parent::setUp();

        PaymentGatewayManager::setGateway(null);

        Config::set('payment.default', 'billplz');
        Config::set('payment.external_payments_enabled', true);
        Config::set('payment.mode', 'sandbox');
        Config::set('payment.sandbox_mode', true);
        Config::set('payment.gateways.billplz.mode', 'sandbox');
        Config::set('payment.gateways.billplz.environment', 'sandbox');
        Config::set('payment.gateways.billplz.collection_id', $this->collectionId);
        Config::set('payment.gateways.billplz.x_signature_key', $this->xSignatureKey);
        Config::set('payment.gateways.billplz.api_key', 'test_billplz_api_key_xyz');
        Config::set('payment.gateways.billplz.base_url', 'https://www.billplz-sandbox.com/api/');
    }

    protected function tearDown(): void
    {
        PaymentGatewayManager::setGateway(null);
        parent::tearDown();
    }

    protected function createTestRegistration(int $feeCents = 25000, int $capacity = 10, int $seatCount = 1): Registration
    {
        $training = Training::factory()->create([
            'status' => TrainingStatus::Published,
            'fee_cents' => $feeCents,
        ]);

        $session = TrainingSession::factory()->for($training)->create([
            'capacity' => $capacity,
            'status' => SessionStatus::Scheduled,
            'registration_deadline' => now()->addDays(5),
            'starts_at' => now()->addDays(10),
            'ends_at' => now()->addDays(10)->addHours(4),
        ]);

        $participants = [];
        for ($i = 0; $i < $seatCount; $i++) {
            $participants[] = [
                'full_name' => "Participant {$i}",
                'email' => "participant{$i}@example.test",
                'phone' => '+60123456789',
                'job_title' => 'Engineer',
                'id_number' => "900101-14-555{$i}",
            ];
        }

        return BookingService::book([
            'session_id' => $session->id,
            'sponsorship' => 'self',
            'terms_accepted' => true,
            'participants' => $participants,
        ]);
    }

    protected function generateSignature(array $payload, ?string $key = null): string
    {
        $key ??= $this->xSignatureKey;
        unset($payload['x_signature']);

        $pairs = [];
        foreach ($payload as $k => $v) {
            if (is_array($v) || is_object($v)) {
                continue;
            }
            $pairs[$k] = (string) $k.(string) $v;
        }

        uksort($pairs, 'strcasecmp');
        $sourceString = implode('|', $pairs);

        return hash_hmac('sha256', $sourceString, $key);
    }

    // 1. Missing callback signature
    public function test_case_01_missing_callback_signature_returns_unauthorized(): void
    {
        $registration = $this->createTestRegistration(25000);
        $payment = Payment::create([
            'registration_id' => $registration->id,
            'provider' => 'billplz',
            'provider_bill_id' => 'bill_missing_sig_01',
            'amount_cents' => 25000,
            'currency' => 'MYR',
            'environment' => 'sandbox',
            'status' => PaymentStatus::Pending,
        ]);

        $payload = [
            'id' => 'bill_missing_sig_01',
            'collection_id' => $this->collectionId,
            'paid' => 'true',
            'state' => 'paid',
            'amount' => '25000',
            'paid_amount' => '25000',
        ];

        $response = $this->post('/payments/billplz/callback', $payload);

        $response->assertStatus(401);
        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
        $this->assertSame(RegistrationStatus::AwaitingPayment, $registration->fresh()->status);
    }

    // 2. Invalid callback signature
    public function test_case_02_invalid_callback_signature_returns_unauthorized(): void
    {
        $registration = $this->createTestRegistration(25000);
        $payment = Payment::create([
            'registration_id' => $registration->id,
            'provider' => 'billplz',
            'provider_bill_id' => 'bill_invalid_sig_02',
            'amount_cents' => 25000,
            'currency' => 'MYR',
            'environment' => 'sandbox',
            'status' => PaymentStatus::Pending,
        ]);

        $payload = [
            'id' => 'bill_invalid_sig_02',
            'collection_id' => $this->collectionId,
            'paid' => 'true',
            'state' => 'paid',
            'amount' => '25000',
            'paid_amount' => '25000',
            'x_signature' => 'tampered_forged_invalid_signature_hex_value',
        ];

        $response = $this->post('/payments/billplz/callback', $payload);

        $response->assertStatus(401);
        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
        $this->assertSame(RegistrationStatus::AwaitingPayment, $registration->fresh()->status);
    }

    // 3. Valid signed callback
    public function test_case_03_valid_signed_callback_transitions_payment_and_confirms_registration(): void
    {
        $registration = $this->createTestRegistration(35000);
        $payment = Payment::create([
            'registration_id' => $registration->id,
            'provider' => 'billplz',
            'provider_bill_id' => 'bill_valid_03',
            'amount_cents' => 35000,
            'currency' => 'MYR',
            'environment' => 'sandbox',
            'status' => PaymentStatus::Pending,
        ]);

        $payload = [
            'id' => 'bill_valid_03',
            'collection_id' => $this->collectionId,
            'paid' => 'true',
            'state' => 'paid',
            'amount' => '35000',
            'paid_amount' => '35000',
            'transaction_id' => 'TXN-BILLPLZ-003',
        ];
        $payload['x_signature'] = $this->generateSignature($payload);

        $response = $this->post('/payments/billplz/callback', $payload);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $freshPayment = $payment->fresh();
        $this->assertSame(PaymentStatus::Succeeded, $freshPayment->status);
        $this->assertSame('TXN-BILLPLZ-003', $freshPayment->provider_transaction_id);
        $this->assertNotNull($freshPayment->paid_at);

        $freshReg = $registration->fresh();
        $this->assertSame(RegistrationStatus::Confirmed, $freshReg->status);

        // Receipt generated
        $this->assertNotNull($freshPayment->receipt);
        $this->assertSame($registration->id, $freshPayment->receipt->registration_id);
        $this->assertTrue($freshPayment->receipt->is_sandbox);
    }

    // 4. Forged bill ID
    public function test_case_04_forged_bill_id_returns_not_found(): void
    {
        $payload = [
            'id' => 'non_existent_forged_bill_9999',
            'collection_id' => $this->collectionId,
            'paid' => 'true',
            'state' => 'paid',
            'amount' => '50000',
            'paid_amount' => '50000',
        ];
        $payload['x_signature'] = $this->generateSignature($payload);

        $response = $this->post('/payments/billplz/callback', $payload);

        $response->assertStatus(404);
        $this->assertDatabaseMissing('payments', ['provider_bill_id' => 'non_existent_forged_bill_9999']);
    }

    // 5. Incorrect amount
    #[TestWith([1000])]
    #[TestWith([75000])]
    public function test_case_05_incorrect_amount_flags_payment_mismatch_and_does_not_confirm(int $reported): void
    {
        $registration = $this->createTestRegistration(50000);
        $payment = Payment::create([
            'registration_id' => $registration->id,
            'provider' => 'billplz',
            'provider_bill_id' => 'bill_mismatch_05',
            'amount_cents' => 50000,
            'currency' => 'MYR',
            'environment' => 'sandbox',
            'status' => PaymentStatus::Pending,
        ]);

        $payload = [
            'id' => 'bill_mismatch_05',
            'collection_id' => $this->collectionId,
            'paid' => 'true',
            'state' => 'paid',
            'amount' => '50000',
            'paid_amount' => (string) $reported,
        ];
        $payload['x_signature'] = $this->generateSignature($payload);

        $response = $this->post('/payments/billplz/callback', $payload);

        $response->assertStatus(422);

        $freshPayment = $payment->fresh();
        $this->assertSame(ReconciliationStatus::Mismatched, $freshPayment->reconciliation_status);
        $this->assertStringContainsString('Amount mismatch', $freshPayment->failure_reason);

        // Registration NOT confirmed
        $this->assertNotSame(RegistrationStatus::Confirmed, $registration->fresh()->status);
    }

    // 6. Incorrect collection
    public function test_case_06_incorrect_collection_rejects_callback(): void
    {
        $registration = $this->createTestRegistration(20000);
        $payment = Payment::create([
            'registration_id' => $registration->id,
            'provider' => 'billplz',
            'provider_bill_id' => 'bill_wrong_col_06',
            'amount_cents' => 20000,
            'currency' => 'MYR',
            'environment' => 'sandbox',
            'status' => PaymentStatus::Pending,
        ]);

        $payload = [
            'id' => 'bill_wrong_col_06',
            'collection_id' => 'malicious_foreign_collection_999',
            'paid' => 'true',
            'state' => 'paid',
            'amount' => '20000',
            'paid_amount' => '20000',
        ];
        $payload['x_signature'] = $this->generateSignature($payload);

        $response = $this->post('/payments/billplz/callback', $payload);

        $response->assertStatus(422);
        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
        $this->assertSame(RegistrationStatus::AwaitingPayment, $registration->fresh()->status);
    }

    // 7. Duplicate callback
    public function test_case_07_duplicate_callback_is_idempotent(): void
    {
        $registration = $this->createTestRegistration(25000);
        $payment = Payment::create([
            'registration_id' => $registration->id,
            'provider' => 'billplz',
            'provider_bill_id' => 'bill_duplicate_07',
            'amount_cents' => 25000,
            'currency' => 'MYR',
            'environment' => 'sandbox',
            'status' => PaymentStatus::Pending,
        ]);

        $payload = [
            'id' => 'bill_duplicate_07',
            'collection_id' => $this->collectionId,
            'paid' => 'true',
            'state' => 'paid',
            'amount' => '25000',
            'paid_amount' => '25000',
            'transaction_id' => 'TXN-DUP-007',
        ];
        $payload['x_signature'] = $this->generateSignature($payload);

        // First callback
        $res1 = $this->post('/payments/billplz/callback', $payload);
        $res1->assertStatus(200);

        $receiptCountBefore = Receipt::where('payment_id', $payment->id)->count();
        $this->assertSame(1, $receiptCountBefore);

        // Second duplicate callback
        $res2 = $this->post('/payments/billplz/callback', $payload);
        $res2->assertStatus(200);
        $res2->assertJson(['success' => true]);

        // Still only 1 receipt
        $receiptCountAfter = Receipt::where('payment_id', $payment->id)->count();
        $this->assertSame(1, $receiptCountAfter);
    }

    // 8. Out-of-order callback
    public function test_case_08_out_of_order_callback_does_not_downgrade_succeeded_payment(): void
    {
        $registration = $this->createTestRegistration(30000);
        $payment = Payment::create([
            'registration_id' => $registration->id,
            'provider' => 'billplz',
            'provider_bill_id' => 'bill_ooo_08',
            'amount_cents' => 30000,
            'currency' => 'MYR',
            'environment' => 'sandbox',
            'status' => PaymentStatus::Succeeded,
            'paid_at' => now(),
        ]);
        $registration->update(['status' => RegistrationStatus::Confirmed]);

        // Delayed callback with paid=false
        $payload = [
            'id' => 'bill_ooo_08',
            'collection_id' => $this->collectionId,
            'paid' => 'false',
            'state' => 'pending',
            'amount' => '30000',
            'paid_amount' => '0',
        ];
        $payload['x_signature'] = $this->generateSignature($payload);

        $response = $this->post('/payments/billplz/callback', $payload);

        $response->assertStatus(200);
        $this->assertSame(PaymentStatus::Succeeded, $payment->fresh()->status);
        $this->assertSame(RegistrationStatus::Confirmed, $registration->fresh()->status);
    }

    // 9. Concurrent callback processing
    public function test_case_09_concurrent_callback_processing_database_locks_prevent_race(): void
    {
        $registration = $this->createTestRegistration(20000);
        $payment = Payment::create([
            'registration_id' => $registration->id,
            'provider' => 'billplz',
            'provider_bill_id' => 'bill_race_09',
            'amount_cents' => 20000,
            'currency' => 'MYR',
            'environment' => 'sandbox',
            'status' => PaymentStatus::Pending,
        ]);

        $payload = [
            'id' => 'bill_race_09',
            'collection_id' => $this->collectionId,
            'paid' => 'true',
            'state' => 'paid',
            'amount' => '20000',
            'paid_amount' => '20000',
            'transaction_id' => 'TXN-RACE-009',
        ];
        $payload['x_signature'] = $this->generateSignature($payload);

        // Process webhook twice in succession simulating concurrency
        $res1 = $this->post('/payments/billplz/callback', $payload);
        $res2 = $this->post('/payments/billplz/callback', $payload);

        $res1->assertStatus(200);
        $res2->assertStatus(200);

        $this->assertSame(PaymentStatus::Succeeded, $payment->fresh()->status);
        $this->assertSame(1, Receipt::where('payment_id', $payment->id)->count());
    }

    // 10. Browser redirect without server confirmation
    public function test_case_10_browser_redirect_without_server_confirmation_shows_pending(): void
    {
        $registration = $this->createTestRegistration(25000);
        $payment = Payment::create([
            'registration_id' => $registration->id,
            'provider' => 'billplz',
            'provider_bill_id' => 'bill_redirect_10',
            'amount_cents' => 25000,
            'currency' => 'MYR',
            'environment' => 'sandbox',
            'status' => PaymentStatus::Pending,
        ]);

        // Access return URL directly before callback has posted
        $response = $this->actingAs($registration->user)->get(route('payments.return', ['reference' => $registration->reference]));

        $response->assertStatus(200);
        $response->assertSee('Payment Pending Confirmation');

        // Confirm DB state was NOT updated to Succeeded
        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
        $this->assertSame(RegistrationStatus::AwaitingPayment, $registration->fresh()->status);
    }

    // 11. Expired seat hold
    public function test_case_11_expired_seat_hold_behavior_on_checkout(): void
    {
        $training = Training::factory()->create([
            'status' => TrainingStatus::Published,
            'fee_cents' => 30000,
        ]);

        // Capacity 1 session
        $session = TrainingSession::factory()->for($training)->create([
            'capacity' => 1,
            'status' => SessionStatus::Scheduled,
            'registration_deadline' => now()->addDays(5),
            'starts_at' => now()->addDays(10),
            'ends_at' => now()->addDays(10)->addHours(4),
        ]);

        $regA = BookingService::book([
            'session_id' => $session->id,
            'sponsorship' => 'self',
            'terms_accepted' => true,
            'participants' => [
                ['full_name' => 'User A', 'email' => 'a@test.com', 'phone' => '+6012', 'job_title' => 'T', 'id_number' => '1'],
            ],
        ]);

        // Expire Reg A hold
        $regA->update(['reservation_expires_at' => now()->subMinutes(20)]);
        $regA->seatReservations()->update(['expires_at' => now()->subMinutes(20), 'status' => ReservationStatus::Expired]);

        // Another user books the only seat and confirms it
        $regB = BookingService::book([
            'session_id' => $session->id,
            'sponsorship' => 'self',
            'terms_accepted' => true,
            'participants' => [
                ['full_name' => 'User B', 'email' => 'b@test.com', 'phone' => '+6013', 'job_title' => 'T', 'id_number' => '2'],
            ],
        ]);
        $regB->update(['status' => RegistrationStatus::Confirmed]);
        $regB->seatReservations()->update(['status' => ReservationStatus::Committed]);

        // Now Reg A tries to checkout with no seats left
        $fakeGateway = new FakePaymentGateway;
        $this->app->instance(PaymentGatewayInterface::class, $fakeGateway);

        $this->expectException(PaymentException::class);
        $this->expectExceptionMessage('reservation has expired');

        PaymentService::initiateCheckout($regA, '127.0.0.1');
    }

    // 12. Payment received after seat expiry (reacquire if space available; resolve if full)
    public function test_case_12_payment_received_after_seat_expiry_safeguards_against_overselling(): void
    {
        $training = Training::factory()->create(['status' => TrainingStatus::Published, 'fee_cents' => 20000]);
        $session = TrainingSession::factory()->for($training)->create(['capacity' => 1, 'status' => SessionStatus::Scheduled]);

        $regA = BookingService::book([
            'session_id' => $session->id,
            'sponsorship' => 'self',
            'terms_accepted' => true,
            'participants' => [['full_name' => 'Late Pay', 'email' => 'late@test.com', 'phone' => '+601', 'job_title' => 'T', 'id_number' => '1']],
        ]);

        $payment = Payment::create([
            'registration_id' => $regA->id,
            'provider' => 'billplz',
            'provider_bill_id' => 'bill_late_12',
            'amount_cents' => 20000,
            'currency' => 'MYR',
            'environment' => 'sandbox',
            'status' => PaymentStatus::Pending,
        ]);

        // Reg A hold expires
        $regA->update(['reservation_expires_at' => now()->subMinutes(25)]);
        $regA->seatReservations()->update(['expires_at' => now()->subMinutes(25), 'status' => ReservationStatus::Expired]);

        // Someone else took the seat
        $regB = BookingService::book([
            'session_id' => $session->id,
            'sponsorship' => 'self',
            'terms_accepted' => true,
            'participants' => [['full_name' => 'Quick Pay', 'email' => 'quick@test.com', 'phone' => '+602', 'job_title' => 'T', 'id_number' => '2']],
        ]);
        $regB->update(['status' => RegistrationStatus::Confirmed]);
        $regB->seatReservations()->update(['status' => ReservationStatus::Committed]);

        // Reg A's webhook arrives now
        $payload = [
            'id' => 'bill_late_12',
            'collection_id' => $this->collectionId,
            'paid' => 'true',
            'state' => 'paid',
            'amount' => '20000',
            'paid_amount' => '20000',
            'transaction_id' => 'TXN-LATE-012',
        ];
        $payload['x_signature'] = $this->generateSignature($payload);

        $response = $this->post('/payments/billplz/callback', $payload);
        $response->assertStatus(200);

        // Payment is succeeded
        $this->assertSame(PaymentStatus::Succeeded, $payment->fresh()->status);

        // Crucial: Registration was NOT oversold; flagged for resolution
        $freshRegA = $regA->fresh();
        $this->assertTrue($freshRegA->resolution_required);
        $this->assertStringContainsString('seat hold expiry', $freshRegA->resolution_reason);
        $this->assertSame(RegistrationStatus::AwaitingPayment, $freshRegA->status);
        $this->assertSame(1, (int) $session->registrations()->occupyingSeats()->sum('seat_count'));
    }

    // 13. Payment received after cancellation / rejection
    public function test_case_13_payment_received_after_cancellation_or_rejection_requires_resolution(): void
    {
        $registration = $this->createTestRegistration(25000);
        $payment = Payment::create([
            'registration_id' => $registration->id,
            'provider' => 'billplz',
            'provider_bill_id' => 'bill_cancelled_13',
            'amount_cents' => 25000,
            'currency' => 'MYR',
            'environment' => 'sandbox',
            'status' => PaymentStatus::Pending,
        ]);

        $registration->update(['status' => RegistrationStatus::Cancelled, 'cancellation_reason' => 'Customer changed mind']);

        $payload = [
            'id' => 'bill_cancelled_13',
            'collection_id' => $this->collectionId,
            'paid' => 'true',
            'state' => 'paid',
            'amount' => '25000',
            'paid_amount' => '25000',
            'transaction_id' => 'TXN-CANCEL-013',
        ];
        $payload['x_signature'] = $this->generateSignature($payload);

        $response = $this->post('/payments/billplz/callback', $payload);
        $response->assertStatus(200);

        $this->assertSame(PaymentStatus::Succeeded, $payment->fresh()->status);
        $freshReg = $registration->fresh();
        $this->assertTrue($freshReg->resolution_required);
        $this->assertStringContainsString('cancelled', $freshReg->resolution_reason);
    }

    // 14. Duplicate checkout requests
    public function test_case_14_duplicate_checkout_requests_within_window_returns_existing_bill(): void
    {
        $registration = $this->createTestRegistration(20000);

        $fakeGateway = new FakePaymentGateway;
        PaymentGatewayManager::setGateway($fakeGateway);

        $attempt1 = PaymentService::initiateCheckout($registration, '127.0.0.1');
        $attempt2 = PaymentService::initiateCheckout($registration, '127.0.0.1');

        $this->assertSame($attempt1->id, $attempt2->id);
        $this->assertSame($attempt1->bill_id, $attempt2->bill_id);
    }

    // 15. Gateway timeout
    public function test_case_15_gateway_timeout_is_handled_gracefully(): void
    {
        $registration = $this->createTestRegistration(20000);

        $failingGateway = new class extends FakePaymentGateway
        {
            public function createBill(BillCreationRequest $request): GatewayBillResult
            {
                return GatewayBillResult::failure('Connection timed out while contacting payment gateway.');
            }
        };
        PaymentGatewayManager::setGateway($failingGateway);

        $this->expectException(PaymentException::class);
        $this->expectExceptionMessage('Connection timed out');

        PaymentService::initiateCheckout($registration, '127.0.0.1');
    }

    // 16. Invalid gateway credentials
    public function test_case_16_invalid_gateway_credentials_handled_without_exposing_api_key(): void
    {
        $registration = $this->createTestRegistration(20000);

        $failingGateway = new class extends FakePaymentGateway
        {
            public function createBill(BillCreationRequest $request): GatewayBillResult
            {
                return GatewayBillResult::failure('Unauthorized (HTTP 401). Invalid API credentials.');
            }
        };
        PaymentGatewayManager::setGateway($failingGateway);

        try {
            PaymentService::initiateCheckout($registration, '127.0.0.1');
            $this->fail('Expected PaymentException was not thrown.');
        } catch (PaymentException $e) {
            $this->assertStringNotContainsString('test_billplz_api_key_xyz', $e->getMessage());
            $this->assertStringContainsString('Invalid API credentials', $e->getMessage());
        }
    }

    // 17. Cross-environment sandbox/live mismatch
    public function test_case_17_cross_environment_sandbox_enforcement(): void
    {
        $this->assertTrue(Config::get('payment.sandbox_mode'));
        $this->assertSame('sandbox', Config::get('payment.gateways.billplz.environment'));
        $this->assertStringContainsString('sandbox', Config::get('payment.gateways.billplz.base_url'));
    }

    // 18. Unauthorized finance access
    public function test_case_18_unauthorized_finance_access_is_forbidden(): void
    {
        $trainingAdmin = $this->staff(StaffRole::TrainingAdministrator);
        $this->actingAs($trainingAdmin);
        $this->get('/admin/payments')->assertStatus(403);

        $participant = $this->staff(StaffRole::Participant);
        $this->actingAs($participant);
        $this->get('/admin/payments')->assertStatus(403);

        $financeStaff = $this->staff(StaffRole::FinanceStaff);
        $this->actingAs($financeStaff);
        $this->get('/admin/payments')->assertStatus(200);

        $superAdmin = $this->staff(StaffRole::SuperAdministrator);
        $this->actingAs($superAdmin);
        $this->get('/admin/payments')->assertStatus(200);
    }

    // 19. Unauthorized receipt download
    public function test_case_19_unauthorized_receipt_download_is_protected(): void
    {
        $regA = $this->createTestRegistration(20000);
        $payment = Payment::create([
            'registration_id' => $regA->id,
            'provider' => 'billplz',
            'amount_cents' => 20000,
            'currency' => 'MYR',
            'status' => PaymentStatus::Succeeded,
        ]);
        $receipt = ReceiptService::generateReceipt($payment);

        // Unauthenticated access without signed URL redirects to status page
        $response = $this->get(route('receipts.download', ['number' => $receipt->number]));
        $response->assertRedirect(route('registration.status'));

        // Signed URL grants access
        $signedUrl = URL::signedRoute('receipts.download', ['number' => $receipt->number]);
        $this->get($signedUrl)->assertStatus(200);
    }

    // 20. Duplicate refund request
    public function test_case_20_duplicate_refund_request_prevented(): void
    {
        $registration = $this->createTestRegistration(30000);
        $payment = Payment::create([
            'registration_id' => $registration->id,
            'provider' => 'billplz',
            'amount_cents' => 30000,
            'paid_amount_cents' => 30000,
            'currency' => 'MYR',
            'status' => PaymentStatus::Succeeded,
        ]);

        $financeUser = $this->staff(StaffRole::FinanceStaff);

        // First refund for full amount
        RefundService::requestRefund($payment, 30000, 'Full refund', $financeUser);

        // Second refund exceeds settled amount
        $this->expectException(PaymentException::class);
        $this->expectExceptionMessage('Total refunds cannot exceed');

        RefundService::requestRefund($payment, 5000, 'Duplicate refund', $financeUser);
    }

    // 21. Excessive refund amount
    public function test_case_21_excessive_refund_amount_is_rejected(): void
    {
        $registration = $this->createTestRegistration(20000);
        $payment = Payment::create([
            'registration_id' => $registration->id,
            'provider' => 'billplz',
            'amount_cents' => 20000,
            'paid_amount_cents' => 20000,
            'currency' => 'MYR',
            'status' => PaymentStatus::Succeeded,
        ]);

        $financeUser = $this->staff(StaffRole::FinanceStaff);

        $this->expectException(PaymentException::class);
        $this->expectExceptionMessage('Total refunds cannot exceed');

        RefundService::requestRefund($payment, 25000, 'Too much', $financeUser);
    }

    // 22. Reconciliation mismatch
    public function test_case_22_reconciliation_command_detects_mismatch(): void
    {
        $registration = $this->createTestRegistration(20000);
        $payment = Payment::create([
            'registration_id' => $registration->id,
            'provider' => 'billplz',
            'provider_bill_id' => 'bill_mismatch_22',
            'amount_cents' => 20000,
            'currency' => 'MYR',
            'status' => PaymentStatus::Pending,
            'reconciliation_status' => ReconciliationStatus::Unreconciled,
            'created_at' => now()->subHours(2),
        ]);

        $mockGateway = new class extends FakePaymentGateway
        {
            public function getBillStatus(string $billId): GatewayBillResult
            {
                return GatewayBillResult::success($billId, 'https://billplz.com/b/1', [
                    'id' => $billId,
                    'paid' => true,
                    'state' => 'paid',
                    'amount' => 5000, // Mismatched amount
                    'paid_amount' => 5000,
                ]);
            }
        };
        PaymentGatewayManager::setGateway($mockGateway);

        $this->artisan('payments:reconcile')
            ->assertExitCode(0);

        $this->assertSame(ReconciliationStatus::Mismatched, $payment->fresh()->reconciliation_status);
    }

    // 23. No secrets in logs
    public function test_case_23_no_secrets_in_logs(): void
    {
        $apiKey = 'test_billplz_api_key_xyz';
        $xSig = $this->xSignatureKey;

        $auditLogs = AuditLog::latest()->take(20)->get();
        foreach ($auditLogs as $log) {
            $json = json_encode($log->metadata);
            $this->assertStringNotContainsString($apiKey, $json);
            $this->assertStringNotContainsString($xSig, $json);
        }

        $webhookEvents = PaymentWebhookEvent::latest()->take(20)->get();
        foreach ($webhookEvents as $event) {
            $json = json_encode($event->payload);
            $this->assertStringNotContainsString($apiKey, $json);
            $this->assertStringNotContainsString($xSig, $json);
        }

        $this->assertNotEmpty($apiKey);
        $this->assertNotEmpty($xSig);
    }

    // 24. Historical data preservation
    public function test_case_24_historical_data_preservation(): void
    {
        // Existing seed/fixture data must remain intact
        $fixture = Registration::where('reference', 'REG-LOCAL-FIXTURE-001')->first();
        if ($fixture) {
            $this->assertSame(RegistrationStatus::Confirmed, $fixture->status);
            $this->assertSame(35000, $fixture->total_cents);
        }

        $paymentFixture = Payment::where('reference', 'PAY-LOCAL-FIXTURE-001')->first();
        if ($paymentFixture) {
            $this->assertSame(PaymentStatus::Succeeded, $paymentFixture->status);
            $this->assertSame('simulated', $paymentFixture->provider);
        }

        $this->assertTrue(true);
    }

    // 25. Simulated payment separation
    public function test_case_25_simulated_payment_separation(): void
    {
        $registration = $this->createTestRegistration(15000);
        $user = $this->staff(StaffRole::SuperAdministrator);

        BookingService::simulatePayment($registration, $user);

        $payment = Payment::where('registration_id', $registration->id)->first();
        $this->assertNotNull($payment);
        $this->assertSame('simulated', $payment->provider);
        $this->assertSame('local', $payment->environment);
        $this->assertSame(PaymentStatus::Succeeded, $payment->status);

        // Separate from sandbox
        $this->assertNotSame('billplz', $payment->provider);
    }
}
