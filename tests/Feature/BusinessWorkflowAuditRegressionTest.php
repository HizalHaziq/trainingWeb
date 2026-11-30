<?php

namespace Tests\Feature;

use App\Actions\UpdateTrainingSessionSchedule;
use App\Enums\CompanyCoordinatorRole;
use App\Enums\CompanyCoordinatorStatus;
use App\Enums\PaymentAttemptStatus;
use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Enums\SessionStatus;
use App\Enums\StaffRole;
use App\Filament\Resources\Payments\Pages\ListPayments;
use App\Models\Company;
use App\Models\CompanyCoordinator;
use App\Models\NotificationOutbox;
use App\Models\Participant;
use App\Models\Payment;
use App\Models\PaymentAttempt;
use App\Models\Registration;
use App\Models\RegistrationParticipant;
use App\Models\Training;
use App\Models\TrainingSession;
use App\Models\User;
use App\Services\BookingService;
use App\Services\CompanyEmployeeService;
use App\Services\CompanyPortalBookingService;
use App\Services\Payment\ReceiptService;
use App\Services\Payment\StripePaymentService;
use App\Services\RegistrationWithdrawalService;
use App\Services\ReportService;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

class BusinessWorkflowAuditRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_company_stripe_return_page_links_to_company_portal_receipt_and_payment_routes(): void
    {
        Mail::fake();
        $company = Company::factory()->verified()->create();
        $user = User::factory()->create();
        $user->assignRole(StaffRole::Participant);
        $training = Training::factory()->published()->create(['fee_cents' => 50000]);
        $session = TrainingSession::factory()->for($training)->create(['capacity' => 10, 'status' => SessionStatus::Open, 'fee_cents' => 50000]);
        $registration = Registration::factory()->for($session, 'session')->for($user)->create([
            'company_id' => $company->id,
            'company_snapshot' => $company->toRegistrationSnapshot(),
            'company_approval_required' => true,
            'sponsorship' => 'company',
            'status' => RegistrationStatus::Confirmed,
            'seat_count' => 1,
            'total_cents' => 50000,
        ]);
        $payment = Payment::create([
            'registration_id' => $registration->id,
            'provider' => 'stripe',
            'environment' => 'test',
            'amount_cents' => 50000,
            'paid_amount_cents' => 50000,
            'currency' => 'MYR',
            'status' => PaymentStatus::Succeeded,
            'payment_intent_id' => 'pi_test_return_link_001',
            'provider_transaction_id' => 'pi_test_return_link_001',
            'paid_at' => now(),
            'metadata' => ['received_currency' => 'MYR'],
        ]);
        $receipt = ReceiptService::generateReceipt($payment);

        $signedReturnUrl = URL::temporarySignedRoute('payments.return', now()->addHour(), ['reference' => $registration->reference]);

        $response = $this->get($signedReturnUrl);

        $response->assertOk()
            ->assertSee(route('company.registrations.receipt', ['reference' => $registration->reference]), false)
            ->assertSee(route('company.registrations.payment', ['reference' => $registration->reference]), false)
            ->assertDontSee(route('receipts.download', ['number' => $receipt->number]), false);
    }

    public function test_throttled_individual_sign_in_and_confirm_routes_use_isolated_rate_limit_buckets(): void
    {
        Mail::fake();

        for ($i = 1; $i <= 3; $i++) {
            $email = "bucket.user{$i}@example.test";
            $this->post(route('individual.request-link'), ['email' => $email])->assertRedirect();
            $outbox = NotificationOutbox::where('recipient_email', $email)
                ->where('notification_type', 'status_verification')
                ->latest('id')
                ->firstOrFail();
            $confirmUrl = Crypt::decryptString($outbox->payload['encrypted_link']);
            $this->post($confirmUrl)->assertRedirect(route('individual.dashboard'));
            $this->post(route('individual.sign-out'))->assertRedirect(route('individual.sign-in'));
        }

        // 4th distinct sign-in request must still be allowed (bucket limit is 5, not polluted by confirm POSTs)
        $this->post(route('individual.request-link'), ['email' => 'bucket.user4@example.test'])
            ->assertRedirect();
    }

    public function test_rescheduling_session_notifies_affected_participants_and_company_billing_contact(): void
    {
        Mail::fake();
        $staff = $this->staff(StaffRole::TrainingAdministrator);
        $company = Company::factory()->verified()->create(['billing_email' => 'billing.sched@example.test']);
        $coordUser = User::factory()->create(['email' => 'coord.sched@example.test']);
        $coordUser->assignRole(StaffRole::Participant);
        $coordinator = CompanyCoordinator::create([
            'company_id' => $company->id,
            'user_id' => $coordUser->id,
            'role' => CompanyCoordinatorRole::PrimaryCoordinator,
            'status' => CompanyCoordinatorStatus::Approved,
            'is_primary' => true,
            'position' => 'HR Manager',
            'booking_permissions' => ['approve' => true, 'billing' => true, 'self_approve' => true],
        ]);
        $emp1 = CompanyEmployeeService::addEmployee($company, [
            'full_name' => 'Staff One',
            'email' => 'staff.one.sched@example.test',
            'phone' => '+60123001111',
        ], $coordUser);
        $emp2 = CompanyEmployeeService::addEmployee($company, [
            'full_name' => 'Staff Two',
            'email' => 'staff.two.sched@example.test',
            'phone' => '+60123002222',
        ], $coordUser);

        $training = Training::factory()->published()->create(['fee_cents' => 0]);
        $session = TrainingSession::factory()->for($training)->create(['capacity' => 10, 'status' => SessionStatus::Open, 'fee_cents' => 0]);

        $registration = CompanyPortalBookingService::registerEmployees($coordinator, $session, [$emp1->id, $emp2->id], true);
        BookingService::approve($registration, $coordUser, companyApprover: $coordinator);

        app(UpdateTrainingSessionSchedule::class)->handle($session->fresh(), [
            'starts_at' => $session->starts_at->addDays(3),
            'ends_at' => $session->ends_at->addDays(3),
            'status_note' => 'Rescheduled due to venue maintenance',
        ], $staff);

        $notifiedEmails = NotificationOutbox::where('notification_type', 'session_cancelled_or_postponed')
            ->pluck('recipient_email')
            ->all();

        $this->assertContains('billing.sched@example.test', $notifiedEmails);
        $this->assertContains('staff.one.sched@example.test', $notifiedEmails);
        $this->assertContains('staff.two.sched@example.test', $notifiedEmails);
    }

    public function test_failed_stripe_payment_dispatches_payment_failed_notification(): void
    {
        Mail::fake();
        Config::set('payment.gateways.stripe.mode', 'test');
        $training = Training::factory()->published()->create(['fee_cents' => 50000]);
        $session = TrainingSession::factory()->for($training)->create(['capacity' => 10, 'status' => SessionStatus::Open, 'fee_cents' => 50000]);
        $registration = BookingService::book([
            'session_id' => $session->id,
            'sponsorship' => 'self',
            'terms_accepted' => true,
            'participants' => [[
                'full_name' => 'Declined Card Learner',
                'email' => 'declined.card@example.test',
                'phone' => '+60129998888',
            ]],
        ]);
        $payment = Payment::create([
            'registration_id' => $registration->id,
            'provider' => 'stripe',
            'environment' => 'test',
            'amount_cents' => 50000,
            'currency' => 'MYR',
            'status' => PaymentStatus::Pending,
        ]);
        $attempt = PaymentAttempt::create([
            'registration_id' => $registration->id,
            'payment_id' => $payment->id,
            'provider' => 'stripe',
            'environment' => 'test',
            'amount_cents' => 50000,
            'currency' => 'MYR',
            'status' => PaymentAttemptStatus::Pending,
            'checkout_session_id' => 'cs_test_fail_notif_001',
            'expires_at' => now()->addMinutes(15),
        ]);

        app(StripePaymentService::class)->apply($attempt, [
            'id' => 'cs_test_fail_notif_001',
            'object' => 'checkout.session',
            'livemode' => false,
            'mode' => 'payment',
            'status' => 'open',
            'payment_status' => 'unpaid',
            'amount_total' => 50000,
            'currency' => 'myr',
            'payment_intent' => [
                'id' => 'pi_test_fail_notif_001',
                'object' => 'payment_intent',
                'livemode' => false,
                'status' => 'requires_payment_method',
                'amount' => 50000,
                'amount_received' => 0,
                'currency' => 'myr',
            ],
        ]);

        $this->assertTrue(
            NotificationOutbox::where('recipient_email', 'declined.card@example.test')
                ->where('notification_type', 'payment_failed')
                ->exists()
        );
    }

    public function test_company_payment_page_preserves_stored_cohort_rate_after_participant_withdrawal(): void
    {
        Company::flushSchemaCache();
        CompanyCoordinator::flushSchemaCache();
        Mail::fake();
        $staff = $this->staff(StaffRole::RegistrationStaff);
        $company = Company::factory()->verified()->create();
        $coordUser = User::factory()->create();
        $coordUser->assignRole(StaffRole::Participant);
        $coordinator = CompanyCoordinator::create([
            'company_id' => $company->id,
            'user_id' => $coordUser->id,
            'role' => CompanyCoordinatorRole::PrimaryCoordinator,
            'status' => CompanyCoordinatorStatus::Approved,
            'is_primary' => true,
            'position' => 'HR Lead',
            'booking_permissions' => ['approve' => true, 'billing' => true, 'self_approve' => true],
        ]);
        $empIds = [];
        for ($i = 1; $i <= 5; $i++) {
            $empIds[] = CompanyEmployeeService::addEmployee($company, [
                'full_name' => "Cohort Member {$i}",
                'email' => "cohort{$i}.wdr@example.test",
                'phone' => "+6012400000{$i}",
            ], $coordUser)->id;
        }
        $training = Training::factory()->published()->create(['fee_cents' => 50000]);
        $session = TrainingSession::factory()->for($training)->create(['capacity' => 20, 'status' => SessionStatus::Open, 'fee_cents' => 50000]);

        $registration = CompanyPortalBookingService::registerEmployees($coordinator, $session, $empIds, true);
        BookingService::approve($registration, $coordUser, companyApprover: $coordinator);
        $payment = Payment::create([
            'registration_id' => $registration->id,
            'provider' => 'stripe',
            'environment' => 'test',
            'amount_cents' => 250000,
            'paid_amount_cents' => 250000,
            'currency' => 'MYR',
            'status' => PaymentStatus::Succeeded,
            'payment_intent_id' => 'pi_test_wdr_rate_001',
            'paid_at' => now(),
            'metadata' => ['received_currency' => 'MYR'],
        ]);
        $registration->update(['status' => RegistrationStatus::Confirmed, 'reservation_expires_at' => null]);
        $registration->companyInvoice->update(['status' => 'paid', 'payment_id' => $payment->id, 'paid_at' => now()]);

        $attendee = $registration->registrationParticipants()->firstOrFail();
        RegistrationWithdrawalService::request($registration, $attendee->id, $coordinator, 'Reassigned');
        RegistrationWithdrawalService::review($registration, $attendee->id, $staff, true, 'Approved seat release');

        $this->post(route('company.login.submit'), [
            'email' => $coordUser->email,
            'password' => 'password',
        ])->assertRedirect(route('company.dashboard'));

        $this->get(route('company.registrations.payment', $registration->reference))
            ->assertOk()
            ->assertSee('5 &times; RM 500.00 stored cohort rate', false)
            ->assertSee('(4 active, 1 withdrawn)')
            ->assertDontSee('RM 625.00');
    }

    public function test_payments_csv_export_reports_zero_paid_amount_for_pending_and_failed_payments(): void
    {
        $finance = $this->staff(StaffRole::FinanceStaff);
        $training = Training::factory()->published()->create(['fee_cents' => 50000]);
        $session = TrainingSession::factory()->for($training)->create(['capacity' => 10, 'status' => SessionStatus::Open, 'fee_cents' => 50000]);
        $registration = Registration::factory()->for($session, 'session')->create(['total_cents' => 50000]);

        $pending = Payment::create([
            'registration_id' => $registration->id,
            'provider' => 'stripe',
            'environment' => 'test',
            'amount_cents' => 50000,
            'paid_amount_cents' => 0,
            'currency' => 'MYR',
            'status' => PaymentStatus::Pending,
        ]);
        $settled = Payment::create([
            'registration_id' => $registration->id,
            'provider' => 'stripe',
            'environment' => 'test',
            'amount_cents' => 50000,
            'paid_amount_cents' => 50000,
            'currency' => 'MYR',
            'status' => PaymentStatus::Succeeded,
            'paid_at' => now(),
        ]);

        $this->actingAs($finance);
        $component = Livewire::test(ListPayments::class)->callAction(TestAction::make('export_csv')->table());
        $download = $component->effects['download'] ?? null;
        $this->assertNotNull($download);
        $csv = base64_decode((string) $download['content'], true);
        $this->assertIsString($csv);

        $rows = array_map('str_getcsv', array_filter(explode("\n", trim($csv))));
        $byRef = [];
        foreach (array_slice($rows, 1) as $row) {
            $byRef[$row[0]] = $row;
        }

        $this->assertSame('500.00', $byRef[$pending->reference][4]);
        $this->assertSame('0.00', $byRef[$pending->reference][5]);
        $this->assertSame('500.00', $byRef[$settled->reference][4]);
        $this->assertSame('500.00', $byRef[$settled->reference][5]);
    }

    public function test_completion_summary_excludes_withdrawn_participants_and_receipt_uses_company_snapshot_name(): void
    {
        $company = Company::factory()->verified()->create(['name' => 'Original Legal Name Sdn Bhd']);
        $training = Training::factory()->published()->create(['fee_cents' => 50000]);
        $session = TrainingSession::factory()->for($training)->create([
            'starts_at' => now()->subDays(3),
            'ends_at' => now()->subDays(2),
            'registration_deadline' => now()->subDays(5),
            'capacity' => 10,
            'status' => SessionStatus::Completed,
            'fee_cents' => 50000,
        ]);
        $registration = Registration::factory()->for($session, 'session')->create([
            'company_id' => $company->id,
            'company_snapshot' => $company->toRegistrationSnapshot(),
            'sponsorship' => 'company',
            'status' => RegistrationStatus::Confirmed,
            'seat_count' => 1,
            'total_cents' => 100000,
        ]);
        $p1 = Participant::factory()->create();
        $p2 = Participant::factory()->create();
        RegistrationParticipant::create(['registration_id' => $registration->id, 'participant_id' => $p1->id, 'fee_cents' => 50000]);
        RegistrationParticipant::create(['registration_id' => $registration->id, 'participant_id' => $p2->id, 'fee_cents' => 50000, 'withdrawn_at' => now()->subDays(4)]);

        // Rename company after booking — receipt must retain original snapshot name
        $company->update(['name' => 'Renamed Entity Sdn Bhd']);
        $payment = Payment::create([
            'registration_id' => $registration->id,
            'provider' => 'stripe',
            'environment' => 'test',
            'amount_cents' => 100000,
            'paid_amount_cents' => 100000,
            'currency' => 'MYR',
            'status' => PaymentStatus::Succeeded,
            'payment_intent_id' => 'pi_test_snap_001',
            'paid_at' => now(),
            'metadata' => ['received_currency' => 'MYR'],
        ]);
        $receipt = ReceiptService::generateReceipt($payment);
        $pdfBytes = Storage::disk('local')->get($receipt->file_path);

        $this->assertStringContainsString('Original Legal Name Sdn Bhd', $pdfBytes);
        $this->assertStringNotContainsString('Renamed Entity Sdn Bhd', $pdfBytes);

        $summary = ReportService::getTrainingCompletionSummary()->firstWhere('session_id', $session->id);
        $this->assertNotNull($summary);
        $this->assertSame(1, $summary->enrolled_participants);
    }
}
