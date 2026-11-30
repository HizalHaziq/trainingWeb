<?php

namespace Tests\Feature;

use App\Enums\CertificateStatus;
use App\Enums\DeliveryType;
use App\Enums\RegistrationStatus;
use App\Enums\ReservationStatus;
use App\Enums\StaffRole;
use App\Exceptions\BookingException;
use App\Livewire\PublicTrainingRegistration;
use App\Models\Certificate;
use App\Models\Company;
use App\Models\Registration;
use App\Models\RegistrationVerificationToken;
use App\Models\Training;
use App\Models\TrainingSession;
use App\Models\User;
use App\Services\BookingService;
use App\Services\CompanyDirectoryService;
use App\Services\CompanyVerificationService;
use App\Services\RegistrationStatusService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CompanyRegistrationAndSelectionTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Company::flushSchemaCache();
        Registration::flushSchemaCache();

        if (Role::count() === 0) {
            $this->seed(RolePermissionSeeder::class);
        }
    }

    /**
     * @return array{0: Training, 1: TrainingSession}
     */
    private function createBookableSession(int $priceCents = 85000, int $capacity = 25): array
    {
        $training = Training::factory()->published()->create([
            'delivery_type' => DeliveryType::Physical,
            'fee_cents' => $priceCents,
        ]);

        $session = TrainingSession::factory()->for($training)->create([
            'starts_at' => now()->addDays(21),
            'ends_at' => now()->addDays(22),
            'registration_deadline' => now()->addDays(14),
            'capacity' => $capacity,
            'status' => 'scheduled',
        ]);

        return [$training, $session];
    }

    private function createTrainingAdmin(): User
    {
        return $this->staff(StaffRole::SuperAdministrator);
    }

    public function test_selecting_an_existing_verified_company(): void
    {
        [$training, $session] = $this->createBookableSession();
        $verifiedCompany = Company::factory()->verified()->create([
            'name' => 'Plus Malaysia Berhad',
            'registration_number' => '201101026564',
            'billing_email' => 'training-finance@plus.example.test',
        ]);

        Livewire::test(PublicTrainingRegistration::class, ['training' => $training, 'session' => $session])
            ->call('nextStep')
            ->set('participants.0.full_name', 'Ir. Noraini binti Othman')
            ->set('participants.0.email', 'noraini.othman@plus.example.test')
            ->set('participants.0.phone', '+6012-345 6789')
            ->set('participants.0.job_title', 'Senior Highway Safety Engineer')
            ->call('nextStep')
            ->set('sponsorship', 'company')
            ->call('selectExistingCompany', $verifiedCompany->id)
            ->assertSet('selectedCompanyId', $verifiedCompany->id)
            ->assertSet('selectedCompanyName', 'Plus Malaysia Berhad')
            ->call('nextStep')
            ->assertSet('currentStep', 4)
            ->assertSee('Plus Malaysia Berhad')
            ->assertSee('Verified organization')
            ->set('termsAccepted', true)
            ->set('privacyAccepted', true)
            ->call('submit')
            ->assertRedirect(route('company.trainings.register-session', $session));

        $this->assertDatabaseMissing('registrations', ['company_id' => $verifiedCompany->id]);
        $this->assertSame(1, Company::where('name', 'Plus Malaysia Berhad')->count());
    }

    public function test_searching_for_companies_by_partial_name_and_hiding_private_details(): void
    {
        $verifiedA = Company::factory()->verified()->create([
            'name' => 'Borneo Highway Engineering Sdn. Bhd.',
            'registration_number' => '202001055443',
            'billing_email' => 'secret-billing@borneo.example.test',
            'contact_person' => 'Confidential HR Director',
            'phone' => '+6088-998877',
            'billing_address' => 'Confidential Suite 99, Kota Kinabalu',
        ]);

        Company::factory()->pendingVerification()->create([
            'name' => 'Borneo Unverified Logistics Sdn. Bhd.',
            'registration_number' => '202401088990',
        ]);

        Company::factory()->rejected()->create([
            'name' => 'Borneo Rejected Transport Sdn. Bhd.',
            'registration_number' => '202401077665',
        ]);

        Company::factory()->inactive()->create([
            'name' => 'Borneo Inactive Holdings Sdn. Bhd.',
            'registration_number' => '202401066554',
        ]);

        $results = CompanyDirectoryService::searchVerifiedCompanies('borneo highway', '127.0.0.1');

        $this->assertCount(1, $results);
        $this->assertSame([
            'id' => $verifiedA->id,
            'name' => 'Borneo Highway Engineering Sdn. Bhd.',
        ], $results[0]);
        $this->assertArrayNotHasKey('registration_number', $results[0]);
        $this->assertArrayNotHasKey('billing_email', $results[0]);
        $this->assertArrayNotHasKey('contact_person', $results[0]);
        $this->assertArrayNotHasKey('phone', $results[0]);
        $this->assertArrayNotHasKey('billing_address', $results[0]);
    }

    public function test_creating_a_new_company_during_registration_with_pending_verification(): void
    {
        [$training, $session] = $this->createBookableSession();

        Livewire::test(PublicTrainingRegistration::class, ['training' => $training, 'session' => $session])
            ->call('nextStep')
            ->set('participants.0.full_name', 'Hafizul Hakim bin Roslan')
            ->set('participants.0.email', 'hafizul@prasarana-transit.example.test')
            ->set('participants.0.phone', '+6019-223 3445')
            ->call('nextStep')
            ->set('sponsorship', 'company')
            ->call('switchCompanyMode', 'new')
            ->set('company.name', 'Prasarana Urban Transit Mobility Sdn. Bhd.')
            ->set('company.registration_number', '202301044556 (1455667-M)')
            ->set('company.contact_person', 'Puan Salmah binti Idris')
            ->set('company.billing_email', 'training.hr@prasarana-transit.example.test')
            ->set('company.phone', '+603-2299 1999')
            ->set('company.billing_address', 'Menara UOA Bangsar, Kuala Lumpur')
            ->set('company.verification_notes', 'Corporate L&D Division booking for Q4 2026')
            ->call('nextStep')
            ->assertSet('currentStep', 4)
            ->assertSee('Pending verification')
            ->assertSee('New company details will be reviewed')
            ->set('termsAccepted', true)
            ->set('privacyAccepted', true)
            ->call('submit')
            ->assertRedirect(route('company.trainings.register-session', $session));

        $this->assertDatabaseMissing('companies', ['name' => 'Prasarana Urban Transit Mobility Sdn. Bhd.']);
        $this->assertSame([], CompanyDirectoryService::searchVerifiedCompanies('Prasarana Urban Transit'));
    }

    public function test_preventing_duplicate_company_creation_with_same_registration_number(): void
    {
        [$training, $session] = $this->createBookableSession();
        $existing = Company::factory()->verified()->create([
            'name' => 'Unique Acme Safety Engineering Sdn Bhd',
            'registration_number' => '202101012345 (123456-X)',
        ]);

        // Variant 1: 12-digit SSM only
        $match12 = CompanyDirectoryService::detectDuplicates([
            'name' => 'Totally Different Name Sdn Bhd',
            'registration_number' => '202101012345',
        ]);
        $this->assertSame('strong', $match12['type']);
        $this->assertSame($existing->id, $match12['matched_company']?->id);

        // Variant 2: Legacy ROC number without hyphen
        $matchLegacy = CompanyDirectoryService::detectDuplicates([
            'name' => 'Another Name Sdn Bhd',
            'registration_number' => '123456X',
        ]);
        $this->assertSame('strong', $matchLegacy['type']);
        $this->assertSame($existing->id, $matchLegacy['matched_company']?->id);

        $initialCompanyCount = Company::count();

        // Livewire step 3 blocks duplicate creation and offers one-click selection of the existing verified company
        $component = Livewire::test(PublicTrainingRegistration::class, ['training' => $training, 'session' => $session])
            ->call('nextStep')
            ->set('participants.0.full_name', 'Azman bin Ali')
            ->set('participants.0.email', 'azman@acme.example.test')
            ->set('participants.0.phone', '+6012-888 9999')
            ->call('nextStep')
            ->set('sponsorship', 'company')
            ->call('switchCompanyMode', 'new')
            ->set('company.name', 'Unique Acme Safety Malaysia')
            ->set('company.registration_number', '202101012345')
            ->set('company.contact_person', 'Azman bin Ali')
            ->set('company.billing_email', 'billing@acme.example.test')
            ->set('company.phone', '+603-8888 9999')
            ->call('nextStep')
            ->assertHasErrors(['company.name'])
            ->assertSet('currentStep', 3)
            ->assertSet('duplicateWarning.type', 'strong')
            ->assertSet('duplicateWarning.matched_company_id', $existing->id);

        // User clicks the suggested existing company button and proceeds cleanly
        $component->call('useSuggestedCompany', $existing->id)
            ->assertSet('companyMode', 'existing')
            ->assertSet('selectedCompanyId', $existing->id)
            ->call('nextStep')
            ->assertSet('currentStep', 4);

        $this->assertSame($initialCompanyCount, Company::count());
    }

    public function test_detecting_normalized_name_duplicates_across_case_and_legal_suffix_variants(): void
    {
        $existing = Company::factory()->verified()->create([
            'name' => 'ABC Logistics Sdn. Bhd.',
            'registration_number' => '201901011223',
        ]);

        foreach ([
            'ABC Logistics Sdn. Bhd.',
            'ABC LOGISTICS SDN BHD',
            '  abc   logistics   sdn. bhd. ',
            'ABC Logistics Sendirian Berhad',
            'ABC Logistics',
        ] as $variant) {
            $result = CompanyDirectoryService::detectDuplicates([
                'name' => $variant,
                'registration_number' => '',
            ]);

            $this->assertSame('strong', $result['type'], "Expected strong duplicate match for variant: {$variant}");
            $this->assertSame($existing->id, $result['matched_company']?->id);
            $this->assertTrue($result['can_select_existing']);
        }
    }

    public function test_handling_possible_duplicate_submissions_and_flagging_for_staff_review(): void
    {
        [$training, $session] = $this->createBookableSession();
        $hqCompany = Company::factory()->verified()->create([
            'name' => 'ABC Logistics Sdn. Bhd.',
            'registration_number' => '201901011223',
            'billing_email' => 'hq@abclogistics.com.my',
            'phone' => '+603-5544 3322',
        ]);

        // Branch variation ("ABC Logistics Johor Sdn. Bhd.") is detected as a possible match
        $component = Livewire::test(PublicTrainingRegistration::class, ['training' => $training, 'session' => $session])
            ->call('nextStep')
            ->set('participants.0.full_name', 'Siti Sarah binti Zainal')
            ->set('participants.0.email', 'sarah.johor@abclogistics.com.my')
            ->set('participants.0.phone', '+6017-776 6554')
            ->call('nextStep')
            ->set('sponsorship', 'company')
            ->call('switchCompanyMode', 'new')
            ->set('company.name', 'ABC Logistics Johor Sdn. Bhd.')
            ->set('company.registration_number', '202401099112')
            ->set('company.contact_person', 'Siti Sarah binti Zainal')
            ->set('company.billing_email', 'johor-branch@abclogistics.com.my')
            ->set('company.phone', '+607-223 3445')
            ->call('nextStep')
            ->assertHasErrors(['company.name'])
            ->assertSet('currentStep', 3)
            ->assertSet('duplicateWarning.type', 'possible')
            ->assertSet('duplicateWarning.matched_company_id', $hqCompany->id);

        // User confirms this is a distinct regional subsidiary for MIROS staff review
        $component->call('proceedWithPossibleDuplicate')
            ->assertSet('currentStep', 4)
            ->set('termsAccepted', true)
            ->set('privacyAccepted', true)
            ->call('submit')
            ->assertRedirect(route('company.trainings.register-session', $session));

        $this->assertDatabaseMissing('companies', ['duplicate_of_company_id' => $hqCompany->id]);
        $this->assertDatabaseMissing('registrations', ['training_session_id' => $session->id]);
    }

    public function test_rejecting_invalid_nonexistent_inactive_or_unverified_company_id_submissions(): void
    {
        [$training, $session] = $this->createBookableSession();

        $pendingCompany = Company::factory()->pendingVerification()->create(['name' => 'Pending Org Sdn Bhd']);
        $rejectedCompany = Company::factory()->rejected()->create(['name' => 'Rejected Org Sdn Bhd']);
        $inactiveCompany = Company::factory()->inactive()->create(['name' => 'Inactive Org Sdn Bhd']);

        $basePayload = [
            'session_id' => $session->id,
            'sponsorship' => 'company',
            'terms_accepted' => true,
            'participants' => [
                ['full_name' => 'Test User', 'email' => 'tamper@example.test', 'phone' => '+6012-1112222'],
            ],
        ];

        foreach ([999999, $pendingCompany->id, $rejectedCompany->id, $inactiveCompany->id] as $invalidId) {
            try {
                BookingService::book(array_merge($basePayload, ['company_id' => $invalidId]));
                $this->fail("Expected BookingException when booking with non-selectable company_id {$invalidId}");
            } catch (BookingException $e) {
                $this->assertNotEmpty($e->getMessage());
            }
        }

        // Also test Livewire parameter tampering with an unverified company ID
        Livewire::test(PublicTrainingRegistration::class, ['training' => $training, 'session' => $session])
            ->call('selectExistingCompany', $pendingCompany->id)
            ->assertSet('selectedCompanyId', null)
            ->assertHasErrors(['selectedCompanyId']);
    }

    public function test_rejecting_unauthorized_company_approval_actions_and_coordinator_escalation(): void
    {
        [, $session] = $this->createBookableSession();
        $verifiedCompany = Company::factory()->verified()->create(['name' => 'Secure Corp Sdn Bhd']);

        $registration = BookingService::book([
            'session_id' => $session->id,
            'sponsorship' => 'company',
            'company_id' => $verifiedCompany->id,
            'terms_accepted' => true,
            'participants' => [
                ['full_name' => 'Employee One', 'email' => 'employee@securecorp.example.test', 'phone' => '+6012-3334444'],
            ],
        ]);

        $participantUser = $registration->user;
        $this->assertSame($verifiedCompany->id, $registration->company_id);

        // Selecting or submitting a company never grants company management or coordinator permissions
        $this->assertFalse($participantUser->can('companies.manage'));
        $this->assertFalse(Gate::forUser($participantUser)->allows('viewAny', Company::class));
        $this->assertFalse(Gate::forUser($participantUser)->allows('view', $verifiedCompany));
        $this->assertFalse(Gate::forUser($participantUser)->allows('update', $verifiedCompany));
        $this->assertFalse(Gate::forUser($participantUser)->allows('verify', $verifiedCompany));
        $this->assertFalse(Gate::forUser($participantUser)->allows('manageAsCompanyRepresentative', $verifiedCompany));
    }

    public function test_company_bookings_are_excluded_from_public_tracking_and_unverified_billing_cannot_request_a_token(): void
    {
        [, $session] = $this->createBookableSession();
        $companyA = Company::factory()->verified()->create([
            'name' => 'Alpha Transport Sdn Bhd',
            'billing_email' => 'finance@alphatransport.example.test',
        ]);
        $companyB = Company::factory()->verified()->create([
            'name' => 'Beta Logistics Sdn Bhd',
            'billing_email' => 'finance@betalogistics.example.test',
        ]);

        $regA1 = BookingService::book([
            'session_id' => $session->id,
            'sponsorship' => 'company',
            'company_id' => $companyA->id,
            'terms_accepted' => true,
            'participants' => [
                ['full_name' => 'Alice Alpha', 'email' => 'alice@alphatransport.example.test', 'phone' => '+6012-1000001'],
            ],
        ]);

        $regA2 = BookingService::book([
            'session_id' => $session->id,
            'sponsorship' => 'company',
            'company_id' => $companyA->id,
            'terms_accepted' => true,
            'participants' => [
                ['full_name' => 'Bob Alpha', 'email' => 'bob@alphatransport.example.test', 'phone' => '+6012-1000002'],
            ],
        ]);

        $regB1 = BookingService::book([
            'session_id' => $session->id,
            'sponsorship' => 'company',
            'company_id' => $companyB->id,
            'terms_accepted' => true,
            'participants' => [
                ['full_name' => 'Charlie Beta', 'email' => 'charlie@betalogistics.example.test', 'phone' => '+6012-1000003'],
            ],
        ]);

        $this->withSession(['verified_status_email' => 'alice@alphatransport.example.test'])
            ->get(route('registration.status'))->assertOk()
            ->assertDontSee($regA1->reference)->assertDontSee($regA2->reference)->assertDontSee($regB1->reference);

        // An unverified company proposal that tries to spoof a billing_email cannot trigger status verification tokens
        BookingService::book([
            'session_id' => $session->id,
            'sponsorship' => 'company',
            'company_mode' => 'new',
            'terms_accepted' => true,
            'company' => [
                'name' => 'Unverified Spoof Entity Sdn Bhd',
                'registration_number' => '202601099881',
                'contact_person' => 'Attacker',
                'billing_email' => 'unverified-billing-only@external.example.test',
                'phone' => '+6019-9998888',
            ],
            'participants' => [
                ['full_name' => 'Attacker Person', 'email' => 'attacker@external.example.test', 'phone' => '+6019-9998888'],
            ],
        ]);

        RegistrationStatusService::requestVerificationLink('unverified-billing-only@external.example.test');
        $this->assertFalse(
            RegistrationVerificationToken::where('email', 'unverified-billing-only@external.example.test')->exists()
        );
    }

    public function test_concurrent_new_company_submissions_do_not_create_duplicate_records(): void
    {
        [, $session] = $this->createBookableSession();

        $companyPayload = [
            'name' => 'New Horizon Road Safety Sdn. Bhd.',
            'registration_number' => '202501088776',
            'contact_person' => 'Faridah binti Musa',
            'billing_email' => 'hr@newhorizon.example.test',
            'phone' => '+603-7788 9900',
            'billing_address' => 'Shah Alam, Selangor',
        ];

        $reg1 = BookingService::book([
            'session_id' => $session->id,
            'sponsorship' => 'company',
            'company_mode' => 'new',
            'terms_accepted' => true,
            'company' => $companyPayload,
            'participants' => [
                ['full_name' => 'Employee One', 'email' => 'emp1@newhorizon.example.test', 'phone' => '+6012-1112233'],
            ],
        ]);

        // Second submission while company is still pending_verification:
        try {
            BookingService::book([
                'session_id' => $session->id,
                'sponsorship' => 'company',
                'company_mode' => 'new',
                'terms_accepted' => true,
                'company' => $companyPayload,
                'participants' => [
                    ['full_name' => 'Employee Two', 'email' => 'emp2@newhorizon.example.test', 'phone' => '+6012-2223344'],
                ],
            ]);
            $this->fail('Expected duplicate company creation to be blocked when already submitted.');
        } catch (BookingException $e) {
            $this->assertStringContainsString('already been submitted', $e->getMessage());
        }

        $reg2 = BookingService::book([
            'session_id' => $session->id,
            'sponsorship' => 'company',
            'company_mode' => 'new',
            'allow_pending_company_link' => true,
            'terms_accepted' => true,
            'company' => $companyPayload,
            'participants' => [
                ['full_name' => 'Employee Two', 'email' => 'emp2@newhorizon.example.test', 'phone' => '+6012-2223344'],
            ],
        ]);

        $this->assertSame($reg1->company_id, $reg2->company_id);
        $this->assertSame(1, Company::where('canonical_registration_number', '202501088776')->count());
    }

    public function test_preserving_participant_details_when_switching_between_search_and_new_company_modes(): void
    {
        [$training, $session] = $this->createBookableSession();
        $verified = Company::factory()->verified()->create(['name' => 'Metro Fleet Solutions Sdn Bhd']);

        $component = Livewire::test(PublicTrainingRegistration::class, ['training' => $training, 'session' => $session])
            ->call('nextStep')
            ->set('participants.0.full_name', 'Dr. Kamarul Ariffin')
            ->set('participants.0.email', 'kamarul@metrofleet.example.test')
            ->set('participants.0.phone', '+6013-456 7890')
            ->set('participants.0.job_title', 'Head of Fleet Safety')
            ->call('addParticipant')
            ->set('participants.1.full_name', 'Nurul Izzah binti Halim')
            ->set('participants.1.email', 'izzah@metrofleet.example.test')
            ->set('participants.1.phone', '+6013-456 7891')
            ->call('nextStep')
            ->set('sponsorship', 'company')
            ->set('companySearch', 'Metro Fleet')
            ->call('switchCompanyMode', 'new')
            ->assertSet('company.name', 'Metro Fleet')
            ->assertSet('company.contact_person', 'Dr. Kamarul Ariffin')
            ->assertSet('company.billing_email', 'kamarul@metrofleet.example.test')
            ->call('switchCompanyMode', 'existing')
            ->call('selectExistingCompany', $verified->id);

        // Participant roster must remain completely intact after toggling modes
        $component->assertSet('participants.0.full_name', 'Dr. Kamarul Ariffin')
            ->assertSet('participants.0.email', 'kamarul@metrofleet.example.test')
            ->assertSet('participants.1.full_name', 'Nurul Izzah binti Halim')
            ->assertSet('participants.1.email', 'izzah@metrofleet.example.test');
    }

    public function test_correct_booking_and_seat_hold_state_for_existing_and_new_company_registrations(): void
    {
        [, $session] = $this->createBookableSession(priceCents: 120000, capacity: 10);
        $verified = Company::factory()->verified()->create(['name' => 'Verified Sponsor Sdn Bhd']);

        $regExisting = BookingService::book([
            'session_id' => $session->id,
            'sponsorship' => 'company',
            'company_id' => $verified->id,
            'terms_accepted' => true,
            'participants' => [
                ['full_name' => 'Participant Existing 1', 'email' => 'p1@verified.example.test', 'phone' => '+6012-1110001'],
                ['full_name' => 'Participant Existing 2', 'email' => 'p2@verified.example.test', 'phone' => '+6012-1110002'],
            ],
        ]);

        $regNew = BookingService::book([
            'session_id' => $session->id,
            'sponsorship' => 'company',
            'company_mode' => 'new',
            'terms_accepted' => true,
            'company' => [
                'name' => 'Brand New Sponsor Sdn Bhd',
                'registration_number' => '202501055667',
                'contact_person' => 'HR Manager',
                'billing_email' => 'hr@brandnew.example.test',
                'phone' => '+603-5566 7788',
            ],
            'participants' => [
                ['full_name' => 'Participant New 1', 'email' => 'p1@brandnew.example.test', 'phone' => '+6012-2220001'],
            ],
        ]);

        $this->assertSame(RegistrationStatus::AwaitingApproval, $regExisting->status);
        $this->assertSame(ReservationStatus::Held, $regExisting->seatReservation->status);
        $this->assertSame(2, $regExisting->seatReservation->seat_count);

        $this->assertSame(RegistrationStatus::AwaitingApproval, $regNew->status);
        $this->assertSame(ReservationStatus::Held, $regNew->seatReservation->status);
        $this->assertSame(1, $regNew->seatReservation->seat_count);
        $this->assertTrue($regNew->company->isPendingVerification());
        $this->assertSame(7, $session->fresh()->availableSeats());
    }

    public function test_compatibility_with_payment_and_company_approval_workflows(): void
    {
        [, $session] = $this->createBookableSession(priceCents: 65000);
        $admin = $this->createTrainingAdmin();

        $registration = BookingService::book([
            'session_id' => $session->id,
            'sponsorship' => 'company',
            'company_mode' => 'new',
            'terms_accepted' => true,
            'company' => [
                'name' => 'Selangor Freight Safety Sdn Bhd',
                'registration_number' => '202401033445',
                'contact_person' => 'Encik Razak',
                'billing_email' => 'finance@selangorfreight.example.test',
                'phone' => '+603-3344 5566',
            ],
            'participants' => [
                ['full_name' => 'Razak bin Ahmad', 'email' => 'razak@selangorfreight.example.test', 'phone' => '+6012-334 4556'],
            ],
        ]);

        // Staff verifies the company and approves the registration
        CompanyVerificationService::verify($registration->company, $admin, 'SSM verified against registry.');
        $approved = BookingService::approve($registration->fresh(), $admin, 'LO verified.');

        $this->assertSame(RegistrationStatus::AwaitingPayment, $approved->status);

        // Payment confirmation commits the held seats
        $confirmed = BookingService::simulatePayment($approved, $admin);
        $this->assertSame(RegistrationStatus::Confirmed, $confirmed->fresh()->status);
        $this->assertSame(ReservationStatus::Committed, $confirmed->fresh()->seatReservation->status);
    }

    public function test_recurring_annual_registrations_under_the_same_verified_company_preserve_historical_snapshots(): void
    {
        [, $session2025] = $this->createBookableSession();
        [, $session2026] = $this->createBookableSession();
        [, $session2027] = $this->createBookableSession();

        $company = Company::factory()->verified()->create([
            'name' => 'Malaysian Expressways Consortium Berhad',
            'registration_number' => '201501012345',
            'contact_person' => '2025 HR Coordinator',
            'billing_email' => 'hr2025@mecb.example.test',
        ]);

        // 2025 Batch Registration
        $reg2025 = BookingService::book([
            'session_id' => $session2025->id,
            'sponsorship' => 'company',
            'company_id' => $company->id,
            'terms_accepted' => true,
            'participants' => [
                ['full_name' => '2025 Cohort Engineer', 'email' => 'cohort2025@mecb.example.test', 'phone' => '+6012-2025001'],
            ],
        ]);

        // In 2026, company updates its HR contact person and billing email
        $company->update([
            'contact_person' => '2026 Training Manager',
            'billing_email' => 'training2026@mecb.example.test',
        ]);

        $reg2026 = BookingService::book([
            'session_id' => $session2026->id,
            'sponsorship' => 'company',
            'company_id' => $company->id,
            'terms_accepted' => true,
            'participants' => [
                ['full_name' => '2026 Cohort Engineer', 'email' => 'cohort2026@mecb.example.test', 'phone' => '+6012-2026001'],
            ],
        ]);

        // In 2027, company rebrands slightly and updates contact person again
        $company->update([
            'name' => 'Malaysian Expressways Group Berhad',
            'contact_person' => '2027 L&D Director',
        ]);

        $reg2027 = BookingService::book([
            'session_id' => $session2027->id,
            'sponsorship' => 'company',
            'company_id' => $company->id,
            'terms_accepted' => true,
            'participants' => [
                ['full_name' => '2027 Cohort Engineer', 'email' => 'cohort2027@mecb.example.test', 'phone' => '+6012-2027001'],
            ],
        ]);

        // All 3 annual registrations link to the same single Company ID
        $this->assertSame($company->id, $reg2025->company_id);
        $this->assertSame($company->id, $reg2026->company_id);
        $this->assertSame($company->id, $reg2027->company_id);
        $this->assertSame(3, $company->registrations()->count());

        // Each registration's immutable company_snapshot preserves the exact historical company name & contact at booking time
        $this->assertSame('Malaysian Expressways Consortium Berhad', $reg2025->fresh()->companyDisplayName());
        $this->assertSame('2025 HR Coordinator', $reg2025->fresh()->companySnapshotAttribute('contact_person'));
        $this->assertSame('2026 Training Manager', $reg2026->fresh()->companySnapshotAttribute('contact_person'));
        $this->assertSame('Malaysian Expressways Group Berhad', $reg2027->fresh()->companyDisplayName());
    }

    public function test_preserving_historical_registrations_and_certificates_when_company_details_change(): void
    {
        [$training, $session] = $this->createBookableSession(priceCents: 0);
        $admin = $this->createTrainingAdmin();

        $company = Company::factory()->verified()->create([
            'name' => 'Original Roadway Consultants Sdn Bhd',
            'registration_number' => '201801077788',
        ]);

        $registration = BookingService::book([
            'session_id' => $session->id,
            'sponsorship' => 'company',
            'company_id' => $company->id,
            'terms_accepted' => true,
            'participants' => [
                ['full_name' => 'Ir. Zainab binti Kassim', 'email' => 'zainab@roadway.example.test', 'phone' => '+6012-7778899'],
            ],
        ]);

        $registration = BookingService::approve($registration, $admin, 'Approved complimentary corporate seat.');
        $rp = $registration->registrationParticipants()->with('participant')->firstOrFail();

        $certificate = Certificate::create([
            'registration_participant_id' => $rp->id,
            'training_session_id' => $session->id,
            'training_id' => $training->id,
            'participant_id' => $rp->participant_id,
            'approved_by' => $admin->id,
            'number' => 'MIROS-CERT-2026-99001',
            'status' => CertificateStatus::Valid,
            'issued_at' => now(),
            'snapshot' => [
                'participant_name' => 'Ir. Zainab binti Kassim',
                'company_name' => 'Original Roadway Consultants Sdn Bhd',
                'training_title' => $training->title,
            ],
        ]);

        // Now company updates its details and is later marked inactive
        $company->update([
            'name' => 'Renamed Roadway Advisory Berhad',
            'billing_email' => 'new-billing@roadway.example.test',
        ]);
        CompanyVerificationService::deactivate($company, $admin, 'Company merged in 2027.');

        // Historical registration snapshot and issued certificate remain valid and intact
        $this->assertSame('Original Roadway Consultants Sdn Bhd', $registration->fresh()->companyDisplayName());
        $this->assertTrue($certificate->fresh()->isValid());
        $this->assertSame('Original Roadway Consultants Sdn Bhd', $certificate->fresh()->snapshot['company_name']);
        $this->assertSame('Ir. Zainab binti Kassim', $certificate->fresh()->participant->full_name);
    }

    public function test_staff_approving_a_new_company_makes_it_available_in_public_directory(): void
    {
        $admin = $this->createTrainingAdmin();
        $proposal = Company::factory()->pendingVerification()->create([
            'name' => 'Sarawak Smart Traffic Systems Sdn. Bhd.',
            'registration_number' => '202501012399',
        ]);

        $this->assertSame([], CompanyDirectoryService::searchVerifiedCompanies('Sarawak Smart Traffic'));

        $verified = CompanyVerificationService::verify($proposal, $admin, 'Verified SSM certificate.');

        $this->assertTrue($verified->isVerified());
        $this->assertSame($admin->id, $verified->verified_by);
        $this->assertNotNull($verified->verified_at);

        $results = CompanyDirectoryService::searchVerifiedCompanies('Sarawak Smart Traffic');
        $this->assertCount(1, $results);
        $this->assertSame($proposal->id, $results[0]['id']);
    }

    public function test_staff_rejecting_or_requesting_correction_on_a_proposed_company_preserves_linked_registrations(): void
    {
        [, $session] = $this->createBookableSession();
        $admin = $this->createTrainingAdmin();

        $registration = BookingService::book([
            'session_id' => $session->id,
            'sponsorship' => 'company',
            'company_mode' => 'new',
            'terms_accepted' => true,
            'company' => [
                'name' => 'Incomplete Enterprise Proposal',
                'registration_number' => '202501099001',
                'contact_person' => 'Lim Wei Jian',
                'billing_email' => 'lim@incomplete.example.test',
                'phone' => '+6016-888 7766',
            ],
            'participants' => [
                ['full_name' => 'Lim Wei Jian', 'email' => 'lim@incomplete.example.test', 'phone' => '+6016-888 7766'],
            ],
        ]);

        $company = $registration->company;

        // 1. Staff requests corrections
        $needsCorrection = CompanyVerificationService::requestCorrections(
            $company,
            $admin,
            'Please provide full legal entity suffix as registered with SSM.'
        );
        $this->assertTrue($needsCorrection->needsCorrection());
        $this->assertSame('Please provide full legal entity suffix as registered with SSM.', $needsCorrection->correction_notes);

        // 2. Staff rejects the company proposal — linked registration and held seats must be preserved
        $rejected = CompanyVerificationService::reject(
            $company,
            $admin,
            'Entity could not be validated in SSM directory.'
        );
        $this->assertTrue($rejected->isRejected());

        $preservedReg = $registration->fresh(['seatReservation']);
        $this->assertNotNull($preservedReg);
        $this->assertSame(RegistrationStatus::AwaitingApproval, $preservedReg->status);
        $this->assertSame(ReservationStatus::Held, $preservedReg->seatReservation->status);
        $this->assertStringContainsString('rejected', (string) $preservedReg->admin_notes);

        // Approving a registration while its company is rejected is blocked until resolved or verified
        $this->expectException(BookingException::class);
        BookingService::approve($preservedReg, $admin);
    }

    public function test_staff_resolving_a_duplicate_company_into_an_existing_verified_company(): void
    {
        [, $session] = $this->createBookableSession(priceCents: 0);
        $admin = $this->createTrainingAdmin();

        $verifiedTarget = Company::factory()->verified()->create([
            'name' => 'Gamuda Engineering Sdn. Bhd.',
            'registration_number' => '199501011223',
        ]);

        $registration = BookingService::book([
            'session_id' => $session->id,
            'sponsorship' => 'company',
            'company_mode' => 'new',
            'terms_accepted' => true,
            'company' => [
                'name' => 'Gamuda Engineering Kajang Division Sdn. Bhd.',
                'registration_number' => '202501044332',
                'contact_person' => 'Project Admin',
                'billing_email' => 'kajang@gamuda.example.test',
                'phone' => '+603-7491 8888',
            ],
            'participants' => [
                ['full_name' => 'Site Safety Officer', 'email' => 'sso@gamuda.example.test', 'phone' => '+6012-749 1888'],
            ],
        ]);

        $duplicateProposal = $registration->company;
        $this->assertTrue($duplicateProposal->isPendingVerification());

        $resolved = CompanyVerificationService::resolveDuplicate(
            $duplicateProposal,
            $verifiedTarget,
            $admin,
            'Merged division submission into parent verified Gamuda Engineering record.'
        );

        $this->assertTrue($resolved->isInactive());
        $this->assertSame($verifiedTarget->id, $resolved->duplicate_of_company_id);
        $this->assertFalse($resolved->duplicate_review_flag);

        // Registration and participant are now linked to the verified company and can be approved
        $relinkedRegistration = $registration->fresh(['company', 'registrationParticipants.participant']);
        $this->assertSame($verifiedTarget->id, $relinkedRegistration->company_id);
        $this->assertSame($verifiedTarget->id, $relinkedRegistration->registrationParticipants->first()->participant->company_id);

        $approved = BookingService::approve($relinkedRegistration, $admin);
        $this->assertSame(RegistrationStatus::Confirmed, $approved->status);
    }

    public function test_audit_log_creation_for_company_selection_submission_verification_rejection_and_duplicate_resolution(): void
    {
        [, $session] = $this->createBookableSession();
        $admin = $this->createTrainingAdmin();

        $verified = Company::factory()->verified()->create(['name' => 'Audit Verified Corp Sdn Bhd']);

        // 1. Selecting an existing verified company
        BookingService::book([
            'session_id' => $session->id,
            'sponsorship' => 'company',
            'company_id' => $verified->id,
            'terms_accepted' => true,
            'participants' => [
                ['full_name' => 'Audit User 1', 'email' => 'audit1@verified.example.test', 'phone' => '+6012-9000001'],
            ],
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'company.selected_for_registration',
            'subject_type' => Company::class,
            'subject_id' => $verified->id,
        ]);

        // 2. Submitting a new company proposal
        $regNew = BookingService::book([
            'session_id' => $session->id,
            'sponsorship' => 'company',
            'company_mode' => 'new',
            'terms_accepted' => true,
            'company' => [
                'name' => 'Audit New Proposal Sdn Bhd',
                'registration_number' => '202501077111',
                'contact_person' => 'Audit Contact',
                'billing_email' => 'contact@auditnew.example.test',
                'phone' => '+603-9000 0002',
            ],
            'participants' => [
                ['full_name' => 'Audit User 2', 'email' => 'audit2@auditnew.example.test', 'phone' => '+6012-9000002'],
            ],
        ]);

        $proposal = $regNew->company;
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'company.submitted_pending_verification',
            'subject_type' => Company::class,
            'subject_id' => $proposal->id,
        ]);

        // 3. Requesting corrections, verifying, rejecting, and resolving duplicate
        CompanyVerificationService::requestCorrections($proposal, $admin, 'Check SSM digit.');
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'company.corrections_requested',
            'subject_type' => Company::class,
            'subject_id' => $proposal->id,
            'user_id' => $admin->id,
        ]);

        CompanyVerificationService::verify($proposal, $admin, 'Confirmed.');
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'company.verified',
            'subject_type' => Company::class,
            'subject_id' => $proposal->id,
            'user_id' => $admin->id,
        ]);

        $secondProposal = Company::factory()->pendingVerification()->create(['name' => 'Audit Duplicate Proposal Sdn Bhd']);
        CompanyVerificationService::resolveDuplicate($secondProposal, $verified, $admin, 'Merged.');
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'company.duplicate_resolved',
            'subject_type' => Company::class,
            'subject_id' => $secondProposal->id,
            'user_id' => $admin->id,
        ]);

        $thirdProposal = Company::factory()->pendingVerification()->create(['name' => 'Audit Rejected Proposal Sdn Bhd']);
        CompanyVerificationService::reject($thirdProposal, $admin, 'Invalid entity.');
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'company.rejected',
            'subject_type' => Company::class,
            'subject_id' => $thirdProposal->id,
            'user_id' => $admin->id,
        ]);
    }

    public function test_company_search_rate_limiting_and_mobile_keyboard_accessible_selection_markup(): void
    {
        [$training, $session] = $this->createBookableSession();
        $company = Company::factory()->verified()->create([
            'name' => 'Accessible Transport Research Sdn. Bhd.',
        ]);

        $rateLimitId = 'test-rate-limit-client';
        RateLimiter::clear('company-directory-search:'.$rateLimitId);

        for ($i = 0; $i < 45; $i++) {
            $results = CompanyDirectoryService::searchVerifiedCompanies('Accessible Transport', $rateLimitId);
            $this->assertCount(1, $results);
        }

        // 46th request within 60 seconds is throttled and returns empty without throwing 500
        $throttled = CompanyDirectoryService::searchVerifiedCompanies('Accessible Transport', $rateLimitId);
        $this->assertSame([], $throttled);

        RateLimiter::clear('company-directory-search:'.$rateLimitId);

        // Verify accessible ARIA listbox/radiogroup/option attributes in Step 3 markup
        Livewire::test(PublicTrainingRegistration::class, ['training' => $training, 'session' => $session])
            ->call('nextStep')
            ->set('participants.0.full_name', 'Accessibility Tester')
            ->set('participants.0.email', 'a11y@accessible.example.test')
            ->set('participants.0.phone', '+6012-555 6677')
            ->call('nextStep')
            ->set('sponsorship', 'company')
            ->set('companySearch', 'Accessible Transport')
            ->assertSeeHtml('role="radiogroup"')
            ->assertSeeHtml('role="listbox"')
            ->assertSeeHtml('role="option"')
            ->assertSeeHtml('data-test="select-company-'.$company->id.'"')
            ->assertSee('Accessible Transport Research Sdn. Bhd.');
    }
}
