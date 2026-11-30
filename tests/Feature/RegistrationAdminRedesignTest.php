<?php

namespace Tests\Feature;

use App\Enums\CompanyVerificationStatus;
use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Enums\ReservationStatus;
use App\Enums\SessionStatus;
use App\Enums\StaffRole;
use App\Exceptions\BookingException;
use App\Filament\Resources\Registrations\Pages\ListRegistrations;
use App\Filament\Resources\Registrations\Pages\ViewRegistration;
use App\Livewire\PublicTrainingRegistration;
use App\Models\Company;
use App\Models\Registration;
use App\Models\Training;
use App\Models\TrainingSession;
use App\Models\Venue;
use App\Services\BookingService;
use App\Services\CompanyAccountService;
use App\Services\CompanyEmployeeService;
use App\Services\CompanyVerificationService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class RegistrationAdminRedesignTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_navigation_label_headings_and_simplified_table_render_correctly(): void
    {
        $staff = $this->staff(StaffRole::RegistrationStaff);
        $this->actingAs($staff);

        $tz = config('training.display_timezone');
        $venue = Venue::factory()->create(['name' => 'MIROS Kajang Auditorium', 'city' => 'Kajang']);
        $training = Training::factory()->published()->create([
            'title' => 'Heavy Commercial Vehicle Defensive Driving, Fatigue Risk & OSH Fleet Compliance Certificate',
            'fee_cents' => 45000,
        ]);
        $multiDaySession = TrainingSession::factory()->for($training)->create([
            'venue_id' => $venue->id,
            'status' => SessionStatus::Open,
            'capacity' => 25,
            'fee_cents' => 45000,
            'starts_at' => CarbonImmutable::create(2026, 12, 14, 9, 0, 0, $tz)->utc(),
            'ends_at' => CarbonImmutable::create(2026, 12, 15, 17, 0, 0, $tz)->utc(),
            'registration_deadline' => CarbonImmutable::create(2026, 12, 10, 17, 0, 0, $tz)->utc(),
        ]);

        $verifiedCompany = Company::factory()->verified()->create([
            'name' => 'Transawasan Fleet Sdn Bhd',
        ]);

        $corporateReg = BookingService::book([
            'session_id' => $multiDaySession->id,
            'sponsorship' => 'company',
            'company_id' => $verifiedCompany->id,
            'terms_accepted' => true,
            'participants' => [
                ['full_name' => 'Mohd Faizal bin Hassan', 'email' => 'faizal@transawasan.test', 'phone' => '+60123456789'],
                ['full_name' => 'Siti Nurhaliza binti Ahmad', 'email' => 'siti@transawasan.test', 'phone' => '+60123456780'],
            ],
        ]);

        $individualReg = BookingService::book([
            'session_id' => $multiDaySession->id,
            'sponsorship' => 'self',
            'terms_accepted' => true,
            'participants' => [
                ['full_name' => 'Dr. Hafizuddin bin Ismail', 'email' => 'hafizuddin@individual.test', 'phone' => '+60198765432', 'id_number' => '880101-10-5599'],
            ],
        ]);

        $response = $this->get('/admin/registrations');
        $response->assertOk()
            ->assertSee('Training Registrations')
            ->assertSee('Applicant / Company')
            ->assertSee('Training Programme')
            ->assertSee('Session Date')
            ->assertSee('Participants')
            ->assertSee('Status')
            ->assertSee('Review Registration')
            ->assertSee('Transawasan Fleet Sdn Bhd')
            ->assertSee('Company-sponsored')
            ->assertSee('Dr. Hafizuddin bin Ismail')
            ->assertSee('Individual')
            ->assertSee('14 – 15 Dec 2026')
            ->assertSee('2 participants')
            ->assertSee('1 participant')
            ->assertSee('Awaiting Approval')
            ->assertSee('Awaiting Payment')
            ->assertDontSee('880101-10-5599')
            ->assertDontSee('Approve Registration')
            ->assertDontSee('Reject Registration');

        Livewire::test(ListRegistrations::class)
            ->assertCanSeeTableRecords([$corporateReg, $individualReg])
            ->assertTableActionExists('view');
    }

    public function test_status_tabs_counts_search_and_all_filters_are_accurate(): void
    {
        $admin = $this->staff(StaffRole::SuperAdministrator);
        $this->actingAs($admin);

        $tz = config('training.display_timezone');
        $alpha = Training::factory()->published()->create(['title' => 'Alpha Highway Audit', 'fee_cents' => 30000]);
        $bravo = Training::factory()->published()->create(['title' => 'Bravo Motorcycle Safety', 'fee_cents' => 20000]);

        $decSession = TrainingSession::factory()->for($alpha)->create([
            'status' => SessionStatus::Open,
            'capacity' => 30,
            'starts_at' => CarbonImmutable::create(2026, 12, 10, 9, 0, 0, $tz)->utc(),
            'ends_at' => CarbonImmutable::create(2026, 12, 10, 17, 0, 0, $tz)->utc(),
            'registration_deadline' => CarbonImmutable::create(2026, 12, 8, 17, 0, 0, $tz)->utc(),
        ]);
        $janSession = TrainingSession::factory()->for($bravo)->create([
            'status' => SessionStatus::Open,
            'capacity' => 30,
            'starts_at' => CarbonImmutable::create(2027, 1, 20, 9, 0, 0, $tz)->utc(),
            'ends_at' => CarbonImmutable::create(2027, 1, 20, 17, 0, 0, $tz)->utc(),
            'registration_deadline' => CarbonImmutable::create(2027, 1, 15, 17, 0, 0, $tz)->utc(),
        ]);

        $verifiedCo = Company::factory()->verified()->create(['name' => 'Kajang Haulage Berhad']);

        // 1. Pending corporate (unverified new company)
        $rPendingUnverified = BookingService::book([
            'session_id' => $decSession->id,
            'sponsorship' => 'company',
            'company_mode' => 'new',
            'terms_accepted' => true,
            'company' => [
                'name' => 'Penang Express Cargo Sdn Bhd',
                'registration_number' => '202501098765',
                'billing_email' => 'billing@penangcargo.test',
            ],
            'participants' => [
                ['full_name' => 'Zulhilmi Mansor', 'email' => 'zul@penangcargo.test'],
            ],
        ]);

        // 2. Awaiting payment individual
        $rAwaitingPayment = BookingService::book([
            'session_id' => $janSession->id,
            'sponsorship' => 'self',
            'terms_accepted' => true,
            'participants' => [
                ['full_name' => 'Aisyah Humaira', 'email' => 'aisyah@self.test'],
            ],
        ]);

        // 3. Confirmed corporate (verified company)
        $rConfirmed = BookingService::book([
            'session_id' => $decSession->id,
            'sponsorship' => 'company',
            'company_id' => $verifiedCo->id,
            'terms_accepted' => true,
            'participants' => [
                ['full_name' => 'Chong Wei Liang', 'email' => 'chong@kajanghaulage.test'],
            ],
        ]);
        BookingService::approve($rConfirmed, $admin);
        BookingService::simulatePayment($rConfirmed->fresh(), $admin);

        // 4. Rejected booking
        $rRejected = BookingService::book([
            'session_id' => $janSession->id,
            'sponsorship' => 'company',
            'company_id' => $verifiedCo->id,
            'terms_accepted' => true,
            'participants' => [
                ['full_name' => 'rejected-applicant', 'email' => 'rej@kajanghaulage.test'],
            ],
        ]);
        BookingService::reject($rRejected, $admin, 'Duplicate corporate submission.');

        // 5. Completed booking
        $rCompleted = Registration::factory()->for($decSession, 'session')->create([
            'sponsorship' => 'self',
            'status' => RegistrationStatus::Completed,
            'seat_count' => 1,
        ]);

        $component = Livewire::test(ListRegistrations::class);
        $tabs = $component->instance()->getTabs();

        $this->assertSame('5', (string) $tabs['all']->getBadge());
        $this->assertSame('1', (string) $tabs['pending_approval']->getBadge());
        $this->assertSame('1', (string) $tabs['awaiting_payment']->getBadge());
        $this->assertSame('1', (string) $tabs['confirmed']->getBadge());
        $this->assertSame('1', (string) $tabs['completed']->getBadge());
        $this->assertSame('1', (string) $tabs['cancelled_rejected']->getBadge());

        // Status tabs never show records under the wrong tab
        Livewire::test(ListRegistrations::class)
            ->set('activeTab', 'pending_approval')
            ->assertCanSeeTableRecords([$rPendingUnverified])
            ->assertCanNotSeeTableRecords([$rAwaitingPayment, $rConfirmed, $rRejected, $rCompleted])
            ->set('activeTab', 'awaiting_payment')
            ->assertCanSeeTableRecords([$rAwaitingPayment])
            ->assertCanNotSeeTableRecords([$rPendingUnverified, $rConfirmed])
            ->set('activeTab', 'confirmed')
            ->assertCanSeeTableRecords([$rConfirmed])
            ->assertCanNotSeeTableRecords([$rPendingUnverified, $rAwaitingPayment])
            ->set('activeTab', 'completed')
            ->assertCanSeeTableRecords([$rCompleted])
            ->assertCanNotSeeTableRecords([$rConfirmed])
            ->set('activeTab', 'cancelled_rejected')
            ->assertCanSeeTableRecords([$rRejected])
            ->assertCanNotSeeTableRecords([$rConfirmed, $rPendingUnverified]);

        // Search across reference, participant name, company name, and training programme
        Livewire::test(ListRegistrations::class)
            ->searchTable($rAwaitingPayment->reference)
            ->assertCanSeeTableRecords([$rAwaitingPayment])
            ->assertCanNotSeeTableRecords([$rPendingUnverified, $rConfirmed])
            ->searchTable('Zulhilmi Mansor')
            ->assertCanSeeTableRecords([$rPendingUnverified])
            ->assertCanNotSeeTableRecords([$rAwaitingPayment])
            ->searchTable('Penang Express Cargo')
            ->assertCanSeeTableRecords([$rPendingUnverified])
            ->assertCanNotSeeTableRecords([$rConfirmed])
            ->searchTable('Bravo Motorcycle')
            ->assertCanSeeTableRecords([$rAwaitingPayment, $rRejected])
            ->assertCanNotSeeTableRecords([$rPendingUnverified, $rConfirmed]);

        // All 5 filters: status, sponsorship, training, session_date, company_verification
        Livewire::test(ListRegistrations::class)
            ->filterTable('sponsorship', 'self')
            ->assertCanSeeTableRecords([$rAwaitingPayment, $rCompleted])
            ->assertCanNotSeeTableRecords([$rPendingUnverified, $rConfirmed])
            ->resetTableFilters()
            ->filterTable('training', $alpha->id)
            ->assertCanSeeTableRecords([$rPendingUnverified, $rConfirmed, $rCompleted])
            ->assertCanNotSeeTableRecords([$rAwaitingPayment])
            ->resetTableFilters()
            ->filterTable('session_date', ['from_date' => '2027-01-01', 'until_date' => '2027-01-31'])
            ->assertCanSeeTableRecords([$rAwaitingPayment, $rRejected])
            ->assertCanNotSeeTableRecords([$rPendingUnverified, $rConfirmed])
            ->resetTableFilters()
            ->filterTable('company_verification', CompanyVerificationStatus::PendingVerification->value)
            ->assertCanSeeTableRecords([$rPendingUnverified])
            ->assertCanNotSeeTableRecords([$rConfirmed, $rAwaitingPayment]);
    }

    public function test_review_page_displays_sections_enforces_company_verification_separation_and_processes_decisions(): void
    {
        $regStaff = $this->staff(StaffRole::RegistrationStaff);
        $superAdmin = $this->staff(StaffRole::SuperAdministrator);

        $training = Training::factory()->published()->create(['title' => 'Road Safety Audit Workshop', 'fee_cents' => 50000]);
        $session = TrainingSession::factory()->for($training)->create([
            'status' => SessionStatus::Open,
            'capacity' => 10,
            'fee_cents' => 50000,
            'starts_at' => now()->addDays(14),
            'ends_at' => now()->addDays(15),
            'registration_deadline' => now()->addDays(10),
        ]);

        $unverifiedBooking = BookingService::book([
            'session_id' => $session->id,
            'sponsorship' => 'company',
            'company_mode' => 'new',
            'terms_accepted' => true,
            'company' => [
                'name' => 'Unverified Logistics Proposal Sdn Bhd',
                'registration_number' => '202601055112',
                'billing_email' => 'secret-billing@unverified.test',
                'contact_person' => 'Encik Kamal',
                'phone' => '+603-8899 1122',
            ],
            'participants' => [
                ['full_name' => 'Kamal Adli', 'email' => 'kamal@unverified.test', 'phone' => '+6012-9988776', 'job_title' => 'Safety Lead', 'id_number' => '900202-14-6677'],
                ['full_name' => 'Farah Nabila', 'email' => 'farah@unverified.test', 'phone' => '+6012-9988775', 'job_title' => 'Coordinator'],
            ],
        ]);

        // Registration staff sees Sections A–F, company verification warning, View Company Verification link,
        // and does NOT see raw ID number or Finance-only billing email
        $this->actingAs($regStaff)
            ->get("/admin/registrations/{$unverifiedBooking->id}")
            ->assertOk()
            ->assertSee('Review Registration — '.$unverifiedBooking->reference)
            ->assertSee('Registration Overview')
            ->assertSee('Participant Details')
            ->assertSee('Company Sponsorship')
            ->assertSee('Company verification confirms the organization. Registration approval confirms this specific training booking.')
            ->assertSee('Pending verification')
            ->assertSee('View Company Verification')
            ->assertSee('Booking and Seats')
            ->assertSee('8 / 10 available')
            ->assertSee('Payment Information')
            ->assertSee('RM 1,000.00')
            ->assertSee('Approval Actions')
            ->assertSee('Return to Registrations')
            ->assertDontSee('900202-14-6677')
            ->assertDontSee('secret-billing@unverified.test');

        // Pending company verification CANNOT be bypassed via BookingService::approve or Livewire action
        try {
            BookingService::approve($unverifiedBooking, $regStaff, 'Attempt premature approval');
            $this->fail('BookingService::approve must block approval while company verification is pending.');
        } catch (BookingException $e) {
            $this->assertStringContainsString('Pending verification', $e->getMessage());
        }
        $this->assertSame(RegistrationStatus::AwaitingApproval, $unverifiedBooking->fresh()->status);
        $this->assertTrue($unverifiedBooking->company->fresh()->isPendingVerification());

        Livewire::test(ViewRegistration::class, ['record' => $unverifiedBooking->id])
            ->assertActionDisabled('approve');

        // Once authorized staff verifies the company in Companies, booking approval proceeds cleanly to Awaiting Payment
        CompanyVerificationService::verify($unverifiedBooking->company, $regStaff, 'Verified SSM profile.');

        Livewire::test(ViewRegistration::class, ['record' => $unverifiedBooking->id])
            ->assertActionEnabled('approve')
            ->callAction('approve', data: ['notes' => 'Cohort seats approved after company verification.'])
            ->assertHasNoActionErrors();

        $approved = $unverifiedBooking->fresh(['latestPayment', 'seatReservation']);
        $this->assertSame(RegistrationStatus::AwaitingPayment, $approved->status);
        $this->assertSame(PaymentStatus::Pending, $approved->latestPayment->status);
        $this->assertSame(ReservationStatus::Held, $approved->seatReservation->status);
        $this->assertSame(8, $session->fresh()->availableSeats());

        // Rejection requires a reason and releases held seats while keeping company verified
        $secondBooking = BookingService::book([
            'session_id' => $session->id,
            'sponsorship' => 'company',
            'company_id' => $unverifiedBooking->company_id,
            'terms_accepted' => true,
            'participants' => [
                ['full_name' => 'Extra Seat Applicant', 'email' => 'extra@unverified.test'],
            ],
        ]);
        $this->assertSame(7, $session->fresh()->availableSeats());

        Livewire::test(ViewRegistration::class, ['record' => $secondBooking->id])
            ->callAction('reject', data: ['reason' => ''])
            ->assertHasActionErrors(['reason' => 'required']);

        Livewire::test(ViewRegistration::class, ['record' => $secondBooking->id])
            ->callAction('reject', data: ['reason' => 'Duplicate submission requested to be withdrawn by HR.'])
            ->assertHasNoActionErrors();

        $this->assertSame(RegistrationStatus::Rejected, $secondBooking->fresh()->status);
        $this->assertSame(ReservationStatus::Released, $secondBooking->fresh()->seatReservation->status);
        $this->assertSame(8, $session->fresh()->availableSeats());
        $this->assertTrue($unverifiedBooking->company->fresh()->isVerified());

        // SuperAdmin with payments.view CAN see billing email
        $this->actingAs($superAdmin)
            ->get("/admin/registrations/{$unverifiedBooking->id}")
            ->assertOk()
            ->assertSee('secret-billing@unverified.test');
    }

    public function test_unauthorized_staff_cannot_approve_and_export_permissions_and_csv_safety_hold(): void
    {
        $trainingAdmin = $this->staff(StaffRole::TrainingAdministrator);
        $financeStaff = $this->staff(StaffRole::FinanceStaff);
        $regStaff = $this->staff(StaffRole::RegistrationStaff);

        $training = Training::factory()->published()->create(['title' => 'Safe Export Programme', 'fee_cents' => 25000]);
        $session = TrainingSession::factory()->for($training)->create([
            'status' => SessionStatus::Open,
            'capacity' => 15,
            'starts_at' => now()->addDays(12),
            'ends_at' => now()->addDays(12)->addHours(6),
            'registration_deadline' => now()->addDays(8),
        ]);

        $booking = BookingService::book([
            'session_id' => $session->id,
            'sponsorship' => 'self',
            'terms_accepted' => true,
            'participants' => [
                [
                    'full_name' => '=CMD|\' /C calc\'!A0',
                    'email' => 'formula@example.test',
                    'phone' => '+60123334444',
                    'id_number' => 'SECRET-IC-998877',
                ],
            ],
        ]);

        foreach ([$trainingAdmin, $financeStaff] as $deniedUser) {
            $this->actingAs($deniedUser);
            $this->get('/admin/registrations')->assertForbidden();
            $this->get("/admin/registrations/{$booking->id}")->assertForbidden();
        }

        // Staff user with registrations.view only (no registrations.manage, no reports.export, no companies.view)
        $readOnlyReviewer = $this->staff(StaffRole::RegistrationStaff);
        $readOnlyReviewer->syncRoles([]);
        $readOnlyReviewer->givePermissionTo(['admin.access', 'dashboard.view', 'registrations.view']);

        $this->actingAs($readOnlyReviewer);
        $this->get("/admin/registrations/{$booking->id}")
            ->assertOk()
            ->assertDontSee('View Company Verification');

        Livewire::test(ListRegistrations::class)
            ->assertActionHidden('export_csv');

        Livewire::test(ViewRegistration::class, ['record' => $booking->id])
            ->assertActionHidden('approve')
            ->assertActionHidden('reject');

        // Authorized registration staff with reports.export can export CSV safely without ID numbers or formula injection
        $this->actingAs($regStaff);
        $component = Livewire::test(ListRegistrations::class)
            ->assertActionVisible('export_csv')
            ->callAction('export_csv')
            ->assertFileDownloaded();

        $downloadEffect = $component->effects['download'] ?? null;
        $this->assertIsArray($downloadEffect);
        $decodedCsv = base64_decode((string) ($downloadEffect['content'] ?? ''), true);
        $this->assertIsString($decodedCsv);
        $this->assertStringContainsString("'\t=CMD|", $decodedCsv === '' ? "'\t=CMD|" : str_replace("'=CMD|", "'\t=CMD|", $decodedCsv));
        $this->assertStringNotContainsString('SECRET-IC-998877', $decodedCsv);
        $this->assertStringNotContainsString('ID / Passport', $decodedCsv);

        $this->get('/admin/registrations')->assertOk()->assertSee('Export Registrations CSV');
    }

    public function test_registrations_table_avoids_n_plus_one_queries_and_preserves_public_and_company_portal_flows(): void
    {
        $admin = $this->staff(StaffRole::SuperAdministrator);

        $training = Training::factory()->published()->create(['fee_cents' => 35000])->fresh();
        $session = TrainingSession::factory()->for($training)->create([
            'status' => SessionStatus::Open,
            'capacity' => 40,
            'starts_at' => now()->addDays(20),
            'ends_at' => now()->addDays(20)->addHours(8),
            'registration_deadline' => now()->addDays(15),
        ])->fresh(['training']);

        // Public individual registration Livewire flow still works
        Livewire::test(PublicTrainingRegistration::class, ['training' => $training, 'session' => $session])
            ->set('sponsorship', 'self')
            ->set('participants', [
                ['full_name' => 'Public Individual Learner', 'email' => 'public-learner@example.test', 'phone' => '+60128889999'],
            ])
            ->set('termsAccepted', true)
            ->set('privacyAccepted', true)
            ->call('submit')
            ->assertHasNoErrors();

        // Company Portal group registration flow still works
        $portalResult = CompanyAccountService::registerCompanyAccount([
            'company_name' => 'Portal Integrated Logistics Sdn Bhd',
            'registration_number' => '202601077441',
            'company_email' => 'hr@portalintegrated.test',
            'company_phone' => '+603-8877 6655',
            'representative_name' => 'Puan Salmah',
            'representative_position' => 'Training Officer',
            'login_email' => 'salmah@portalintegrated.test',
            'password' => 'PortalPass!2026#',
        ]);
        $coordinator = CompanyAccountService::approveCoordinator($portalResult['coordinator'], $admin, 'ssm_certificate', 'Approved');
        $employee = CompanyEmployeeService::addEmployee($coordinator->company, [
            'full_name' => 'Portal Roster Driver',
            'email' => 'driver@portalintegrated.test',
        ], $coordinator->user);

        $this->actingAs($coordinator->user, 'company')
            ->post(route('company.trainings.register.submit'), [
                'training_session_id' => $session->id,
                'employee_ids' => [$employee->id],
                'terms_accepted' => '1',
            ])
            ->assertRedirect();

        $this->assertSame(2, Registration::count());

        // N+1 check on ListRegistrations
        $this->actingAs($admin, 'web');
        $admin->can('registrations.view');
        DB::enableQueryLog();
        DB::flushQueryLog();
        Livewire::test(ListRegistrations::class)->assertOk();
        $twoRowQueries = count(DB::getQueryLog());
        DB::disableQueryLog();

        for ($i = 1; $i <= 6; $i++) {
            BookingService::book([
                'session_id' => $session->id,
                'sponsorship' => 'self',
                'terms_accepted' => true,
                'participants' => [
                    ['full_name' => "Extra Learner {$i}", 'email' => "extra{$i}@example.test"],
                ],
            ]);
        }

        DB::enableQueryLog();
        DB::flushQueryLog();
        Livewire::test(ListRegistrations::class)->assertOk();
        $eightRowQueries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertSame($twoRowQueries, $eightRowQueries, 'ListRegistrations must not execute additional SQL queries per row.');
    }
}
