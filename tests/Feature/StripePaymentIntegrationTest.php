<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Enums\RefundStatus;
use App\Enums\StaffRole;
use App\Exceptions\PaymentException;
use App\Filament\Resources\Payments\Pages\ListPayments;
use App\Filament\Widgets\FinanceOverview;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\CompanyCoordinator;
use App\Models\Payment;
use App\Models\PaymentAttempt;
use App\Models\PaymentTransaction;
use App\Models\PaymentWebhookEvent;
use App\Models\Receipt;
use App\Models\Registration;
use App\Models\User;
use App\Notifications\StripePaymentReviewNotification;
use App\Services\BookingService;
use App\Services\Payment\PaymentService;
use App\Services\Payment\ReceiptService;
use App\Services\Payment\RefundService;
use App\Services\RegistrationWithdrawalService;
use Filament\Actions\Testing\TestAction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;

class StripePaymentIntegrationTest extends StripeTestCase
{
    public function test_repeated_clicks_reuse_one_attempt_one_sdk_request_and_existing_server_amount(): void
    {
        $registration = $this->registration(2);
        $first = $this->checkout($registration);
        $second = PaymentService::initiateCheckout($registration->fresh(), '127.0.0.1');
        $this->assertSame($first->id, $second->id);
        $this->assertCount(1, $this->stripeRequests);
        $this->assertSame('required', $this->stripeRequests[0]['params']['billing_address_collection']);
        $this->assertSame(50000, $first->amount_cents);
        $this->assertSame('test', $first->environment);
        $this->assertNull($first->bill_id);
        $this->assertNull($first->payment->provider_bill_id);
        $this->assertSame($first->checkout_session_id, $first->payment->checkout_session_id);
        $this->assertTrue($first->provider_expires_at->greaterThan($first->expires_at));
        $this->assertSame(1, PaymentAttempt::where('registration_id', $registration->id)->count());
    }

    public function test_browser_cannot_override_server_price_or_confirm_using_success_parameters(): void
    {
        $registration = $this->registration();
        $this->checkout($registration);
        $this->actingAs($registration->user);
        $this->post(route('payments.initiate', $registration->reference), ['amount_cents' => 1, 'currency' => 'USD'])
            ->assertRedirectContains('https://checkout.stripe.com/');
        $this->get(route('payments.return', ['reference' => $registration->reference, 'paid' => 'true', 'success' => 'true']))
            ->assertOk()->assertSee('Payment processing')->assertSee('STRIPE TEST MODE');
        $this->assertSame('awaiting_payment', $registration->fresh()->status->value);
        $this->assertSame(25000, $registration->latestPayment->amount_cents);
    }

    public function test_missing_keys_create_neither_attempts_nor_remote_sessions(): void
    {
        $registration = $this->registration();
        config(['payment.gateways.stripe.secret' => '']);
        try {
            PaymentService::initiateCheckout($registration, '127.0.0.1');
            $this->fail('Missing credentials must block checkout.');
        } catch (PaymentException) {
            $this->assertSame(0, PaymentAttempt::count());
            $this->assertEmpty($this->stripeRequests);
        }
    }

    public function test_valid_signed_webhook_confirms_seats_and_issues_a_private_test_receipt_once(): void
    {
        $attempt = $this->checkout();
        $paid = $this->paidCheckout($attempt);
        $this->webhook('checkout.session.completed', $paid)->assertOk();
        $payment = $attempt->payment->fresh();
        $this->assertSame(PaymentStatus::Succeeded, $payment->status);
        $this->assertSame('confirmed', $payment->registration->status->value);
        $this->assertSame('committed', $payment->registration->seatReservation->status->value);
        $this->assertSame('pi_'.$attempt->id, $payment->payment_intent_id);
        $this->assertSame(25000, $payment->paid_amount_cents);
        $this->assertTrue($payment->receipt->is_sandbox);
        $this->assertSame(25000, $payment->receipt->total_cents);
        $this->assertSame($payment->registration_id, $payment->receipt->registration_id);
        Storage::disk('local')->assertExists($payment->receipt->file_path);
        $this->assertStringContainsString('TEST RECEIPT', Storage::disk('local')->get($payment->receipt->file_path));
        $this->assertSame(1, PaymentTransaction::where('provider', 'stripe')->count());
        $requests = count($this->stripeRequests);
        $this->webhook('checkout.session.completed', $paid)->assertOk();
        $this->assertCount($requests, $this->stripeRequests);
        $this->assertSame(1, PaymentWebhookEvent::where('provider_event_id', 'evt_automated_fixture')->count());
        $this->assertSame(1, AuditLog::where('event', 'payment.stripe_settled')->count());
        $this->assertArrayNotHasKey('customer_details', PaymentWebhookEvent::first()->payload);
    }

    public function test_invalid_signature_stale_signature_and_live_events_cannot_change_payment(): void
    {
        $attempt = $this->checkout();
        $paid = $this->paidCheckout($attempt);
        $this->postJson(route('payments.stripe.webhook'), ['id' => 'evt_forged'])->assertStatus(400);
        $this->webhook('checkout.session.completed', $paid, signatureTime: time() - 600)->assertStatus(400);
        $this->webhook('checkout.session.completed', $paid, live: true)->assertStatus(400);
        $paid['livemode'] = true;
        $this->webhook('checkout.session.completed', $paid)->assertStatus(400);
        $this->assertSame(PaymentStatus::Pending, $attempt->payment->fresh()->status);
        $this->assertSame(0, PaymentWebhookEvent::count());
    }

    public function test_unpaid_completion_waits_for_authoritative_async_settlement(): void
    {
        $attempt = $this->checkout();
        $id = $attempt->checkout_session_id;
        $this->sessions[$id]['status'] = 'complete';
        $this->webhook('checkout.session.completed', $this->sessions[$id], 'evt_processing')->assertOk();
        $this->assertSame(PaymentStatus::Pending, $attempt->payment->fresh()->status);
        $this->assertNull($attempt->payment->fresh()->receipt);
        $this->webhook('checkout.session.async_payment_succeeded', $this->paidCheckout($attempt), 'evt_async_paid')->assertOk();
        $this->assertSame(PaymentStatus::Succeeded, $attempt->payment->fresh()->status);
    }

    public function test_old_unpaid_event_cannot_downgrade_an_already_settled_payment(): void
    {
        $attempt = $this->checkout();
        $old = $this->sessions[$attempt->checkout_session_id];
        $this->webhook('checkout.session.completed', $this->paidCheckout($attempt), 'evt_paid_first')->assertOk();
        $this->webhook('checkout.session.async_payment_failed', $old, 'evt_old_failed')->assertOk();
        $this->assertSame(PaymentStatus::Succeeded, $attempt->payment->fresh()->status);
        $this->assertSame(1, PaymentTransaction::where('provider', 'stripe')->count());
    }

    public function test_expired_hold_with_full_capacity_preserves_payment_and_requires_staff_review(): void
    {
        $registration = $this->registration(capacity: 1);
        $attempt = $this->checkout($registration);
        $registration->update(['reservation_expires_at' => now()->subMinute()]);
        Registration::factory()->for($registration->session, 'session')->create(['status' => 'confirmed', 'seat_count' => 1]);
        $this->webhook('checkout.session.completed', $this->paidCheckout($attempt))->assertOk();
        $this->assertSame(PaymentStatus::Succeeded, $attempt->payment->fresh()->status);
        $this->assertTrue($registration->fresh()->resolution_required);
        $this->assertSame('awaiting_payment', $registration->fresh()->status->value);
        $this->assertSame(1, (int) $registration->session->registrations()->where('status', 'confirmed')->sum('seat_count'));
        $this->assertNotSame('committed', $registration->fresh()->seatReservation->status->value);
        $this->assertSame('requires_resolution', $attempt->payment->fresh()->reconciliation_status->value);
    }

    public function test_expired_hold_can_be_fulfilled_only_when_capacity_is_still_available(): void
    {
        $attempt = $this->checkout();
        $attempt->registration->update(['reservation_expires_at' => now()->subMinute()]);
        $this->webhook('checkout.session.completed', $this->paidCheckout($attempt))->assertOk();
        $this->assertSame('confirmed', $attempt->registration->fresh()->status->value);
    }

    public function test_success_after_scheduler_cancellation_never_reactivates_booking_automatically(): void
    {
        $attempt = $this->checkout();
        $attempt->registration->update(['reservation_expires_at' => now()->subMinute()]);
        BookingService::expireHeldReservations();
        $this->webhook('checkout.session.completed', $this->paidCheckout($attempt))->assertOk();
        $this->assertSame('cancelled', $attempt->registration->fresh()->status->value);
        $this->assertTrue($attempt->registration->fresh()->resolution_required);
        $this->assertSame(PaymentStatus::Succeeded, $attempt->payment->fresh()->status);
    }

    public static function settlementMismatches(): array
    {
        return [['amount'], ['currency'], ['reference']];
    }

    #[DataProvider('settlementMismatches')]
    public function test_mismatches_preserve_received_payment_without_confirming_seats(string $kind): void
    {
        $attempt = $this->checkout();
        $this->paidCheckout($attempt);
        $id = $attempt->checkout_session_id;
        if ($kind === 'amount') {
            $this->sessions[$id]['payment_intent']['amount_received'] = 24999;
        } elseif ($kind === 'currency') {
            $this->sessions[$id]['payment_intent']['currency'] = 'usd';
        } else {
            $this->sessions[$id]['payment_intent']['metadata']['payment_reference'] = 'PAY-WRONG';
        }
        $this->webhook('checkout.session.completed', $this->sessions[$id])->assertOk();
        $payment = $attempt->payment->fresh();
        $this->assertSame(PaymentStatus::Succeeded, $payment->status);
        $this->assertSame($kind === 'amount' ? 24999 : 25000, $payment->paid_amount_cents);
        $this->assertTrue($payment->registration->resolution_required);
        $this->assertNotSame('confirmed', $payment->registration->status->value);
        $this->assertNull($payment->receipt);
    }

    public function test_provider_outage_retains_unprocessed_event_for_retry(): void
    {
        $attempt = $this->checkout();
        $paid = $this->paidCheckout($attempt);
        $this->stripeResponse('get', '/v1/checkout/sessions/'.$attempt->checkout_session_id,
            ['_status' => 401, 'error' => ['type' => 'invalid_request_error', 'message' => 'Synthetic credentials error']]);
        $this->webhook('checkout.session.completed', $paid)->assertStatus(503);
        $this->assertFalse(PaymentWebhookEvent::first()->processed);
        $this->stripeResponse('get', '/v1/checkout/sessions/'.$attempt->checkout_session_id, $paid);
        $this->webhook('checkout.session.completed', $paid)->assertOk();
        $this->assertTrue(PaymentWebhookEvent::first()->fresh()->processed);
        $this->assertSame(PaymentStatus::Succeeded, $attempt->payment->fresh()->status);
    }

    public function test_hold_expiration_expires_open_provider_session_without_extending_the_booking(): void
    {
        $attempt = $this->checkout();
        $attempt->update(['expires_at' => now()->subMinute()]);
        $attempt->registration->update(['reservation_expires_at' => now()->subMinute()]);
        $this->artisan('reservations:expire')->assertExitCode(0);
        $this->assertSame('expired', $attempt->fresh()->status->value);
        $this->assertSame('expired', $this->sessions[$attempt->checkout_session_id]['status']);
        $this->assertSame('cancelled', $attempt->registration->fresh()->status->value);
    }

    public function test_browser_cancel_is_informational_and_does_not_reverse_verified_state(): void
    {
        $attempt = $this->checkout();
        $this->actingAs($attempt->registration->user);
        $this->get(route('payments.cancel', $attempt->registration->reference))->assertOk()->assertSee('Checkout cancelled');
        $this->assertSame(PaymentStatus::Pending, $attempt->payment->fresh()->status);
        $this->webhook('checkout.session.completed', $this->paidCheckout($attempt))->assertOk();
        $this->get(route('payments.cancel', $attempt->registration->reference))->assertOk()->assertSee('Payment successful');
    }

    public function test_return_and_receipt_never_grant_an_unverified_visitor_access(): void
    {
        $attempt = $this->checkout();
        $this->webhook('checkout.session.completed', $this->paidCheckout($attempt))->assertOk();
        $this->get(route('payments.return', $attempt->registration->reference))->assertRedirect(route('registration.status'));
        $this->get(route('receipts.download', $attempt->payment->fresh()->receipt->number))->assertRedirect(route('registration.status'));
        $this->assertFalse(session()->has('registration_confirmed_'.$attempt->registration->reference));
    }

    public function test_receipt_download_works_for_owner_and_finance_but_not_another_participant(): void
    {
        $attempt = $this->checkout();
        $this->webhook('checkout.session.completed', $this->paidCheckout($attempt))->assertOk();
        $url = route('receipts.download', $attempt->payment->fresh()->receipt->number);
        $this->actingAs($attempt->registration->user)->get($url)->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->actingAs($this->staff(StaffRole::Participant))->get($url)->assertRedirect(route('registration.status'));
        $this->actingAs($this->staff(StaffRole::FinanceStaff))->get($url)->assertOk();
    }

    public function test_approved_refund_stays_pending_until_provider_success_and_is_submitted_once(): void
    {
        $attempt = $this->checkout();
        $this->webhook('checkout.session.completed', $this->paidCheckout($attempt))->assertOk();
        $staff = $this->staff(StaffRole::FinanceStaff);
        $refund = RefundService::requestRefund($attempt->payment->fresh(), 25000, 'Synthetic test refund', $staff);
        $data = ['id' => 're_test_fixture', 'object' => 'refund', 'amount' => 25000, 'currency' => 'myr',
            'payment_intent' => 'pi_'.$attempt->id, 'status' => 'pending', 'created' => now()->timestamp,
            'metadata' => ['refund_reference' => $refund->reference]];
        $this->stripeResponse('post', '/v1/refunds', $data);
        $this->stripeResponse('get', '/v1/refunds/re_test_fixture', $data);
        RefundService::executeStripeRefund($refund, $staff);
        RefundService::executeStripeRefund($refund->fresh(), $staff);
        $this->assertSame(RefundStatus::Approved, $refund->fresh()->status);
        $this->assertNull($refund->fresh()->disbursed_at);
        $this->assertSame(PaymentStatus::Succeeded, $attempt->payment->fresh()->status);
        $posts = array_filter($this->stripeRequests, fn (array $request): bool => $request['method'] === 'post' && $request['path'] === '/v1/refunds');
        $this->assertCount(1, $posts);
        $this->assertContains('Idempotency-Key: '.$refund->idempotency_key, array_values($posts)[0]['headers']);
        $data['status'] = 'succeeded';
        $this->stripeResponse('get', '/v1/refunds/re_test_fixture', $data);
        $this->webhook('refund.updated', $data, 'evt_refunded')->assertOk();
        $this->assertSame(RefundStatus::Succeeded, $refund->fresh()->status);
        $this->assertSame(PaymentStatus::Refunded, $attempt->payment->fresh()->status);
        $data['status'] = 'pending';
        $this->webhook('refund.created', $data, 'evt_old_refund')->assertOk();
        $this->assertSame(RefundStatus::Succeeded, $refund->fresh()->status);
    }

    public function test_stripe_refund_cannot_be_marked_manually_or_over_refunded(): void
    {
        $attempt = $this->checkout();
        $this->webhook('checkout.session.completed', $this->paidCheckout($attempt))->assertOk();
        $staff = $this->staff(StaffRole::FinanceStaff);
        $refund = RefundService::requestRefund($attempt->payment->fresh(), 25000, 'Test', $staff);
        try {
            RefundService::markDisbursed($refund, $staff);
            $this->fail('Stripe cannot be marked refunded manually.');
        } catch (PaymentException) {
            $this->assertSame(RefundStatus::Approved, $refund->fresh()->status);
        }
        $this->expectException(PaymentException::class);
        RefundService::requestRefund($attempt->payment->fresh(), 1, 'Duplicate', $staff);
    }

    public function test_unprivileged_user_cannot_approve_a_refund(): void
    {
        $attempt = $this->checkout();
        $this->webhook('checkout.session.completed', $this->paidCheckout($attempt))->assertOk();
        $this->expectException(AuthorizationException::class);
        RefundService::requestRefund($attempt->payment->fresh(), 100, 'Unauthorized', $this->staff(StaffRole::RegistrationStaff));
    }

    public function test_reconciliation_recovers_missing_webhook_and_keeps_test_revenue_separate(): void
    {
        $attempt = $this->checkout();
        $this->paidCheckout($attempt);
        $this->artisan('payments:reconcile')->assertExitCode(0);
        $this->assertSame('confirmed', $attempt->registration->fresh()->status->value);
        $this->assertSame(PaymentStatus::Succeeded, $attempt->payment->fresh()->status);
        $this->actingAs($this->staff(StaffRole::FinanceStaff));
        Livewire::test(FinanceOverview::class)->assertSee('Stripe test settlements')->assertSee('Confirmed live revenue')->assertSee('MYR 0.00')->assertSee('MYR 250.00');
        $this->get('/admin/payments')->assertOk()->assertSee('STRIPE');
        $this->get('/admin/payments/'.$attempt->payment_id)->assertOk()->assertSee('Stripe Checkout Session');
    }

    public function test_stripe_changes_do_not_modify_historical_billplz_payment(): void
    {
        $registration = $this->registration();
        $historical = Payment::factory()->for($registration)->create(['provider' => 'billplz', 'amount_cents' => 12345, 'status' => 'failed']);
        $before = $historical->fresh()->getRawOriginal();
        $attempt = $this->checkout($registration);
        $this->webhook('checkout.session.completed', $this->paidCheckout($attempt))->assertOk();
        $this->assertSame($before, $historical->fresh()->getRawOriginal());
    }

    public function test_pending_payment_cannot_generate_a_receipt(): void
    {
        $attempt = $this->checkout();
        $this->expectException(PaymentException::class);
        ReceiptService::generateReceipt($attempt->payment);
    }

    public function test_retry_after_uncertain_api_failure_reuses_identical_payload_and_idempotency_key(): void
    {
        $registration = $this->registration();
        $this->stripeResponse('post', '/v1/checkout/sessions', function (): array {
            throw new \RuntimeException('Synthetic uncertain transport failure');
        });
        try {
            PaymentService::initiateCheckout($registration, '127.0.0.1');
            $this->fail('Transport failure must remain retryable.');
        } catch (PaymentException) {
            $this->assertSame('initiated', PaymentAttempt::first()->status->value);
        }
        $this->travel(30)->seconds();
        $attempt = $this->checkout($registration);
        $this->assertSame(1, PaymentAttempt::count());
        $this->assertSame($this->stripeRequests[0]['params'], $this->stripeRequests[1]['params']);
        $this->assertSame($this->stripeRequests[0]['headers'], $this->stripeRequests[1]['headers']);
        $this->assertNotNull($attempt->checkout_session_id);
    }

    public function test_failed_card_event_uses_authoritative_state_and_allows_retry_without_new_checkout(): void
    {
        $attempt = $this->checkout();
        $id = $attempt->checkout_session_id;
        $intent = ['id' => 'pi_failed', 'object' => 'payment_intent', 'livemode' => false,
            'status' => 'requires_payment_method', 'amount' => 25000, 'amount_received' => 0,
            'currency' => 'myr', 'metadata' => $this->sessions[$id]['metadata']];
        $this->sessions[$id]['payment_intent'] = $intent;
        $this->webhook('payment_intent.payment_failed', $intent, 'evt_card_failed')->assertOk();
        $this->assertSame(PaymentStatus::Failed, $attempt->payment->fresh()->status);
        $this->assertNull($attempt->payment->fresh()->receipt);
        $retry = PaymentService::initiateCheckout($attempt->registration->fresh(), '127.0.0.1');
        $this->assertSame($attempt->id, $retry->id);
        $this->actingAs($attempt->registration->user)->get(route('payments.return', $attempt->registration->reference))->assertOk()->assertSee('Payment failed');
    }

    public function test_finance_staff_are_notified_when_verified_payment_cannot_secure_capacity(): void
    {
        $staff = $this->staff(StaffRole::FinanceStaff);
        Notification::fake([StripePaymentReviewNotification::class]);
        $registration = $this->registration(capacity: 1);
        $attempt = $this->checkout($registration);
        $registration->update(['reservation_expires_at' => now()->subMinute()]);
        Registration::factory()->for($registration->session, 'session')->create(['status' => 'confirmed']);
        $this->webhook('checkout.session.completed', $this->paidCheckout($attempt))->assertOk();
        Notification::assertSentTo($staff, StripePaymentReviewNotification::class);
    }

    public function test_signed_checkout_access_survives_the_following_csrf_protected_post(): void
    {
        $attempt = $this->checkout();
        $url = URL::temporarySignedRoute('payments.checkout', now()->addMinutes(5), ['reference' => $attempt->registration->reference]);
        $this->get($url)->assertOk();
        $this->post(route('payments.initiate', $attempt->registration->reference))->assertRedirectContains('https://checkout.stripe.com/');
    }

    public function test_refund_failure_and_external_refund_are_reconciled_without_fabricating_staff_approval(): void
    {
        $attempt = $this->checkout();
        $this->webhook('checkout.session.completed', $this->paidCheckout($attempt))->assertOk();
        $staff = $this->staff(StaffRole::FinanceStaff);
        $refund = RefundService::requestRefund($attempt->payment->fresh(), 10000, 'Synthetic partial refund', $staff);
        $data = ['id' => 're_partial', 'object' => 'refund', 'amount' => 10000, 'currency' => 'myr',
            'payment_intent' => 'pi_'.$attempt->id, 'status' => 'failed', 'metadata' => ['refund_reference' => $refund->reference]];
        $this->stripeResponse('get', '/v1/refunds/re_partial', $data);
        $this->webhook('refund.failed', $data, 'evt_refund_failed')->assertOk();
        $this->assertSame(RefundStatus::Failed, $refund->fresh()->status);
        $this->assertSame(PaymentStatus::Succeeded, $attempt->payment->fresh()->status);
        $data = array_merge($data, ['id' => 're_external', 'amount' => 25000, 'status' => 'succeeded', 'metadata' => []]);
        $this->stripeResponse('get', '/v1/refunds/re_external', $data);
        $this->webhook('refund.created', $data, 'evt_external_refund')->assertOk();
        $payment = $attempt->payment->fresh();
        $this->assertSame(PaymentStatus::Refunded, $payment->status);
        $this->assertSame(25000, $payment->metadata['unmatched_stripe_refunds']['re_external']['amount']);
        $this->assertSame('requires_resolution', $payment->reconciliation_status->value);
        $this->assertSame(1, $payment->refunds()->count());
    }

    public function test_billplz_callback_keeps_its_signature_algorithm_when_stripe_is_selected(): void
    {
        config(['payment.gateways.billplz.x_signature_key' => 'billplz_fixture_secret', 'payment.gateways.billplz.collection_id' => 'collection_fixture']);
        $registration = $this->registration();
        $payment = Payment::factory()->for($registration)->create(['provider' => 'billplz', 'provider_bill_id' => 'legacy_bill', 'amount_cents' => 25000, 'status' => 'pending']);
        $payload = ['id' => 'legacy_bill', 'paid' => 'false', 'state' => 'due', 'amount' => '25000', 'collection_id' => 'collection_fixture'];
        $pairs = [];
        foreach ($payload as $key => $value) {
            $pairs[$key] = $key.$value;
        }
        uksort($pairs, 'strcasecmp');
        $payload['x_signature'] = hash_hmac('sha256', implode('|', $pairs), 'billplz_fixture_secret');
        $this->post(route('payments.billplz.callback'), $payload)->assertOk();
        $this->assertSame(PaymentStatus::Failed, $payment->fresh()->status);
        $this->assertDatabaseHas('payment_webhook_events', ['provider' => 'billplz', 'signature_valid' => true]);
    }

    public function test_billplz_reconciliation_remains_provider_scoped_with_stripe_default(): void
    {
        config(['payment.gateways.billplz.api_key' => 'billplz_fixture_only', 'payment.gateways.billplz.mode' => 'sandbox']);
        $registration = $this->registration();
        $payment = Payment::factory()->for($registration)->create(['provider' => 'billplz', 'provider_bill_id' => 'legacy_reconcile', 'amount_cents' => 25000, 'status' => 'pending']);
        Http::fake(['https://www.billplz-sandbox.com/api/v3/bills/legacy_reconcile' => Http::response(['id' => 'legacy_reconcile', 'paid' => true, 'amount' => 25000, 'paid_amount' => 25000])]);
        $this->artisan('payments:reconcile')->assertExitCode(0);
        $this->assertSame(PaymentStatus::Succeeded, $payment->fresh()->status);
        Http::assertSentCount(1);
        $this->assertEmpty($this->stripeRequests);
    }

    public function test_company_test_checkout_reuses_verified_attempt_and_only_confirms_on_provider_evidence(): void
    {
        $registration = $this->registration(2);
        $company = Company::factory()->create();
        $registration->update(['company_id' => $company->id, 'sponsorship' => 'company']);
        $user = User::factory()->create();
        CompanyCoordinator::create(['company_id' => $company->id, 'user_id' => $user->id,
            'position' => 'Account lead', 'role' => 'primary_coordinator', 'status' => 'approved', 'is_primary' => true]);
        $attempt = $this->checkout($registration);
        config(['payment.company_test_checkout' => true]);
        $this->actingAs($user, 'company')->get(route('company.registrations.payment', $registration->reference))
            ->assertOk()->assertSee('Open Stripe test checkout');
        $this->post(route('company.registrations.checkout', $registration->reference))->assertRedirect($attempt->bill_url);
        $this->assertSame('awaiting_payment', $registration->fresh()->status->value);
        $this->webhook('checkout.session.completed', $this->paidCheckout($attempt))->assertOk();
        $this->assertSame('confirmed', $registration->fresh()->status->value);
        $this->get(route('company.registrations.payment', $registration->reference))->assertSee($attempt->payment->fresh()->receipt->number);
    }

    public function test_company_invoice_is_paid_once_by_a_verified_stripe_settlement(): void
    {
        config(['payment.company_test_checkout' => true]);
        $registration = $this->registration(2);
        $company = Company::factory()->create();
        $coordinator = CompanyCoordinator::create([
            'company_id' => $company->id, 'user_id' => User::factory()->create()->id,
            'position' => 'Company approver', 'role' => 'primary_coordinator', 'status' => 'approved', 'is_primary' => true,
        ]);
        $registration->update([
            'company_id' => $company->id, 'company_snapshot' => $company->toRegistrationSnapshot(),
            'sponsorship' => 'company', 'status' => 'awaiting_approval', 'company_approval_required' => true,
        ]);
        $this->actingAs($coordinator->user, 'company');
        $this->post(route('company.registrations.checkout', $registration->reference))->assertForbidden();
        $this->assertEmpty($this->stripeRequests);
        $this->assertNull($registration->companyInvoice);
        $this->post(route('company.registrations.decision', $registration->reference), ['decision' => 'approve'])
            ->assertRedirect(route('company.registrations.payment', $registration->reference));
        $invoice = $registration->fresh()->companyInvoice;
        $this->assertSame('issued', $invoice->status);
        $this->assertSame(50000, $invoice->total_cents);

        config(['payment.default' => 'billplz']);
        $attempt = $this->checkout($registration->fresh());
        $redirect = $this->post(route('company.registrations.checkout', $registration->reference));
        $redirect->assertRedirect($attempt->bill_url);
        $this->assertSame('issued', $invoice->fresh()->status);

        $checkout = $this->paidCheckout($attempt);
        $this->webhook('checkout.session.completed', $checkout)->assertOk();
        $this->webhook('checkout.session.completed', $checkout)->assertOk();
        $this->assertSame('confirmed', $registration->fresh()->status->value);
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertSame($attempt->payment_id, $invoice->fresh()->payment_id);
        $this->assertSame(1, $registration->companyInvoice()->count());
        $this->assertDatabaseCount('receipts', 1);
        $this->get(route('company.registrations.receipt', $registration->reference))->assertOk()->assertHeader('Content-Type', 'application/pdf');

        $attendees = $registration->registrationParticipants()->orderBy('id')->get();
        $this->post(route('company.registrations.withdrawal', [$registration->reference, $attendees[0]]), [
            'withdrawal_reason' => 'Work schedule conflict',
        ])->assertRedirect();
        $this->assertSame(2, $registration->fresh()->seat_count);
        $staff = $this->staff();
        RegistrationWithdrawalService::review($registration->fresh(), $attendees[0]->id, $staff, true, 'Approved by training coordinator');
        $this->assertNotNull($attendees[0]->fresh()->withdrawn_at);
        $this->assertSame(1, $registration->fresh()->seat_count);
        $this->assertSame(2, $registration->registrationParticipants()->count());
        $this->assertSame(1, $registration->fresh()->seatReservation->seat_count);
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertSame(50000, $attempt->payment->fresh()->paid_amount_cents);
        $this->assertDatabaseCount('refunds', 0);

        $this->post(route('company.registrations.withdrawal', [$registration->reference, $attendees[1]]), [
            'withdrawal_reason' => 'Work schedule conflict',
        ])->assertRedirect();
        RegistrationWithdrawalService::review($registration->fresh(), $attendees[1]->id, $staff, true, 'Final participant withdrew');
        $this->assertSame('cancelled', $registration->fresh()->status->value);
        $this->assertSame('released', $registration->fresh()->seatReservation->status->value);
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertDatabaseCount('refunds', 0);
    }

    public function test_new_individual_account_booking_uses_stripe_when_legacy_provider_is_billplz(): void
    {
        config(['payment.default' => 'billplz']);
        $participant = User::factory()->create();
        $participant->assignRole(StaffRole::Participant);
        $session = $this->registration()->session;
        $session->update(['fee_cents' => 25000]);
        $session->training->update(['status' => 'published', 'published_at' => now()]);

        $this->actingAs($participant, 'individual');
        $booking = BookingService::book([
            'session_id' => $session->id, 'terms_accepted' => true,
            'participants' => [['full_name' => $participant->name, 'email' => $participant->email]],
        ]);
        $attempt = $this->checkout($booking);

        $this->assertSame($participant->id, $booking->user_id);
        $this->assertSame('stripe', $attempt->provider);
        $this->assertSame(25000, $attempt->amount_cents);
        $this->assertSame(1, $booking->payments()->count());
    }

    public function test_finance_transfer_evidence_flags_review_without_posting_money(): void
    {
        $registration = $this->registration();
        $payment = Payment::factory()->for($registration)->create(['status' => 'pending', 'paid_at' => null]);
        $finance = $this->staff(StaffRole::FinanceStaff);
        $this->actingAs($finance);
        Livewire::test(ListPayments::class)
            ->callAction(TestAction::make('flag_for_review')->table($payment), data: [
                'transfer_reference' => 'SYNTH-TRANSFER-01', 'transfer_amount' => '250.00',
                'transfer_date' => now()->toDateString(), 'review_notes' => 'Synthetic statement received for independent review.',
            ])->assertHasNoFormErrors();
        $this->assertSame('pending', $payment->fresh()->status->value);
        $this->assertNull($payment->fresh()->paid_at);
        $this->assertTrue($registration->fresh()->requiresResolution());
        $this->assertSame('awaiting_payment', $registration->fresh()->status->value);
        $this->assertDatabaseHas('audit_logs', ['event' => 'payment.flagged_for_review', 'user_id' => $finance->id,
            'subject_id' => $payment->id, 'metadata->transfer_evidence->reference' => 'SYNTH-TRANSFER-01']);
    }

    public function test_registration_staff_cannot_download_receipts_or_forge_finance_actions(): void
    {
        $attempt = $this->checkout();
        $this->webhook('checkout.session.completed', $this->paidCheckout($attempt))->assertOk();
        $this->actingAs($this->staff(StaffRole::RegistrationStaff));
        $this->get(route('receipts.download', $attempt->payment->fresh()->receipt->number))->assertRedirect(route('registration.status'));
        $this->get('/admin/payments')->assertForbidden();
        $this->get('/admin/payments/'.$attempt->payment_id)->assertForbidden();
    }

    public function test_out_of_order_refund_verifies_original_checkout_before_recording_the_refund(): void
    {
        $attempt = $this->checkout();
        $this->paidCheckout($attempt);
        $data = ['id' => 're_before_checkout', 'object' => 'refund', 'amount' => 25000, 'currency' => 'myr',
            'payment_intent' => 'pi_'.$attempt->id, 'status' => 'succeeded', 'metadata' => []];
        $this->stripeResponse('get', '/v1/refunds/re_before_checkout', $data);
        $this->webhook('refund.created', $data, 'evt_refund_first')->assertOk();
        $payment = $attempt->payment->fresh();
        $this->assertSame(25000, $payment->paid_amount_cents);
        $this->assertSame(PaymentStatus::Refunded, $payment->status);
        $this->assertTrue($payment->registration->resolution_required);
        $this->assertNotNull($payment->receipt);
    }

    public function test_checkout_formats_hold_expiry_as_literal_malaysia_time(): void
    {
        $registration = $this->registration();
        $registration->update(['reservation_expires_at' => '2026-11-01 01:15:00']);
        $this->actingAs($registration->user)->get(route('payments.checkout', $registration->reference))
            ->assertOk()->assertSee('09:15 MYT (01 Nov 2026)');
    }

    public function test_reconciliation_reports_unavailable_provider_without_assuming_success(): void
    {
        $attempt = $this->checkout();
        config(['payment.gateways.stripe.secret' => '']);
        $this->artisan('payments:reconcile')->expectsOutputToContain('Some provider checks could not be verified')->assertExitCode(1);
        $this->assertSame(PaymentStatus::Pending, $attempt->payment->fresh()->status);
        $this->assertSame('flagged', $attempt->payment->fresh()->reconciliation_status->value);
    }

    public function test_company_approval_without_a_timed_hold_retains_its_existing_reservation_policy(): void
    {
        $registration = $this->registration();
        $registration->update(['sponsorship' => 'company', 'company_id' => Company::factory()->create()->id, 'reservation_expires_at' => null]);
        $registration->seatReservation->update(['expires_at' => null]);
        $attempt = $this->checkout($registration);
        $this->assertNull($registration->fresh()->reservation_expires_at);
        $this->assertNull($registration->seatReservation->fresh()->expires_at);
        $this->assertNull($attempt->expires_at);
        $this->assertNotNull($attempt->provider_expires_at);
    }

    public function test_definitive_api_rejection_marks_unpayable_attempt_failed_without_leaking_the_key(): void
    {
        $registration = $this->registration();
        $this->stripeResponse('post', '/v1/checkout/sessions', ['_status' => 401,
            'error' => ['type' => 'invalid_request_error', 'message' => 'Invalid API Key: sk_test_automated_fixture_only']]);
        try {
            PaymentService::initiateCheckout($registration, '127.0.0.1');
            $this->fail('Invalid credentials must not produce a payable session.');
        } catch (PaymentException $exception) {
            $attempt = PaymentAttempt::first();
            $this->assertSame('failed', $attempt->status->value);
            $this->assertSame(PaymentStatus::Failed, $attempt->payment->status);
            $this->assertStringNotContainsString('sk_test_', $exception->getMessage());
            $this->assertNull($attempt->checkout_session_id);
        }
    }

    public function test_a_paid_review_case_cannot_be_charged_again_after_switching_provider(): void
    {
        $attempt = $this->checkout();
        $this->webhook('checkout.session.completed', $this->paidCheckout($attempt))->assertOk();
        $attempt->registration->update(['status' => 'awaiting_approval', 'resolution_required' => true]);
        config(['payment.default' => 'billplz']);
        $registration = $attempt->registration->fresh();
        $this->assertFalse(PaymentService::isEligibleForPayment($registration));
        $this->actingAs($registration->user)->get(route('payments.checkout', $registration->reference))->assertOk()->assertDontSee('Pay Now');
        $this->expectException(PaymentException::class);
        PaymentService::initiateCheckout($registration, '127.0.0.1');
    }

    public function test_replacement_signing_key_rejects_stale_signatures_without_financial_changes(): void
    {
        $attempt = $this->checkout();
        $paid = $this->paidCheckout($attempt);
        $body = json_encode(['id' => 'evt_rotation_fixture', 'object' => 'event', 'livemode' => false,
            'created' => now()->timestamp, 'type' => 'checkout.session.completed', 'data' => ['object' => $paid]], JSON_THROW_ON_ERROR);
        $timestamp = time();
        $oldSignature = hash_hmac('sha256', $timestamp.'.'.$body, config('payment.gateways.stripe.webhook_secret'));
        config(['payment.gateways.stripe.webhook_secret' => 'whsec_replacement_automated_fixture_only']);
        $before = $attempt->payment->fresh()->getRawOriginal();
        $this->call('POST', route('payments.stripe.webhook'), [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_STRIPE_SIGNATURE' => 't='.$timestamp.',v1='.$oldSignature,
        ], $body)->assertStatus(400);
        $this->assertSame($before, $attempt->payment->fresh()->getRawOriginal());
        $this->assertSame(0, PaymentWebhookEvent::count());
        $this->webhook('checkout.session.completed', $paid, 'evt_rotation_fixture')->assertOk();
        $this->webhook('checkout.session.completed', $paid, 'evt_rotation_fixture')->assertOk();
        $this->assertSame(1, PaymentWebhookEvent::count());
        $this->assertSame(PaymentStatus::Succeeded, $attempt->payment->fresh()->status);
        $this->assertSame(1, Receipt::where('payment_id', $attempt->payment_id)->count());
    }
}
