<?php

namespace Tests\Feature;

use App\Actions\UpdateTrainingSessionSchedule;
use App\Enums\CompanyCoordinatorRole;
use App\Enums\CompanyCoordinatorStatus;
use App\Enums\CompanyEmployeeStatus;
use App\Enums\CompanyVerificationStatus;
use App\Enums\RegistrationStatus;
use App\Enums\SessionStatus;
use App\Enums\StaffRole;
use App\Enums\TrainingStatus;
use App\Exceptions\BookingException;
use App\Models\AuditLog;
use App\Models\Certificate;
use App\Models\Company;
use App\Models\CompanyCoordinator;
use App\Models\CompanyEmployee;
use App\Models\Participant;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\Training;
use App\Models\TrainingCategory;
use App\Models\TrainingSession;
use App\Models\User;
use App\Models\Venue;
use App\Services\BookingService;
use App\Services\CertificateEligibilityService;
use App\Services\CompanyAccountService;
use App\Services\CompanyEmployeeService;
use App\Services\CompanyPortalBookingService;
use App\Services\TotpService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\Schema\Grammars\MySqlGrammar;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ViewErrorBag;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\TestCase;
use ZipArchive;

class CompanyPortalTest extends TestCase
{
    use DatabaseTransactions;

    private const string SYNTHETIC_COORDINATOR_PASSWORD = 'synthetic_Coordinator-91!';

    protected function setUp(): void
    {
        parent::setUp();

        Company::flushSchemaCache();
        CompanyCoordinator::flushSchemaCache();
        Registration::flushSchemaCache();
        Certificate::flushSchemaCache();

        if (Role::count() === 0) {
            $this->seed(RolePermissionSeeder::class);
        }

        RateLimiter::clear('company-login:127.0.0.1|coord@abclogistics.test');
        RateLimiter::clear('company-register:127.0.0.1');
        RateLimiter::clear('company-recovery:127.0.0.1');
    }

    private function createStaffAdmin(): User
    {
        $staff = User::factory()->create([
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $staff->assignRole(StaffRole::SuperAdministrator->value);

        return $staff;
    }

    /**
     * @return array{company: Company, coordinator: CompanyCoordinator, user: User}
     */
    private function createApprovedCompanyAccount(
        string $name,
        string $regNo,
        string $email,
        string $password = self::SYNTHETIC_COORDINATOR_PASSWORD,
        ?string $phone = null
    ): array {
        $result = CompanyAccountService::registerCompanyAccount([
            'company_name' => $name,
            'registration_number' => $regNo,
            'company_email' => 'hr@'.explode('@', $email)[1],
            'company_phone' => $phone ?? ('+60 3-'.random_int(1000, 9999).' '.random_int(1000, 9999)),
            'billing_address' => 'Level 5, Jalan Kajang, Selangor',
            'representative_name' => 'HR Representative',
            'representative_position' => 'HR Manager',
            'login_email' => $email,
            'password' => $password,
        ]);

        $staff = $this->createStaffAdmin();
        $approved = CompanyAccountService::approveCoordinator(
            coordinator: $result['coordinator'],
            staff: $staff,
            verificationMethod: 'ssm_certificate',
            notes: 'Verified via SSM profile.'
        );

        return [
            'company' => $approved->company->fresh(),
            'coordinator' => $approved->fresh(['company', 'user']),
            'user' => $approved->user->fresh(),
        ];
    }

    private function createPublishedSession(int $capacity = 30, int $feeCents = 45000, int $daysAhead = 30): TrainingSession
    {
        $category = TrainingCategory::factory()->create();
        $venue = Venue::factory()->create();
        $training = Training::factory()->create([
            'training_category_id' => $category->id,
            'status' => TrainingStatus::Published,
            'published_at' => now()->subDay(),
            'fee_cents' => $feeCents,
            'has_assessment' => false,
        ]);

        return TrainingSession::factory()->create([
            'training_id' => $training->id,
            'venue_id' => $venue->id,
            'status' => SessionStatus::Open,
            'capacity' => $capacity,
            'fee_cents' => $feeCents,
            'starts_at' => now()->addDays($daysAhead),
            'ends_at' => now()->addDays($daysAhead + 2),
            'registration_deadline' => now()->addDays($daysAhead - 2),
            'evaluation_required' => false,
        ]);
    }

    private function completeAndIssueCertificate(Registration $registration, User $staff, ?UploadedFile $manualPdf = null): array
    {
        $approver = CompanyCoordinator::where('company_id', $registration->company_id)->where('user_id', $registration->user_id)->sole();
        $approver->update(['booking_permissions' => ['self_approve' => true]]);
        BookingService::approve($registration, $approver->user, 'Approved for cohort.', companyApprover: $approver);
        $registration->refresh();
        if ($registration->total_cents > 0) {
            BookingService::simulatePayment($registration, $staff);
            $registration->refresh();
        }

        // Conclude session so eligibility criteria pass honestly
        $registration->session->update([
            'registration_deadline' => now()->subDays(6),
            'starts_at' => now()->subDays(5),
            'ends_at' => now()->subDays(3),
            'status' => SessionStatus::Completed,
        ]);

        $issued = [];
        foreach ($registration->registrationParticipants()->get() as $rp) {
            CertificateEligibilityService::approveCompletion($rp, $staff, 'Confirmed attended and completed.');
            $issued[] = $manualPdf
                ? CertificateEligibilityService::issueManualCertificate($rp, $staff, $manualPdf)
                : CertificateEligibilityService::issueCertificate($rp, $staff);
        }

        return $issued;
    }

    public function test_registration_renders_two_required_masked_password_fields(): void
    {
        $response = $this->get(route('company.register'));

        $response->assertOk()->assertSeeTextInOrder([
            '1. Company Information',
            '2. Company Representative',
            '3. Create Login Password',
            'Create Password',
            'Confirm Password',
            'Register Company',
        ]);
        foreach (['password', 'password_confirmation'] as $field) {
            $response->assertSee('for="'.$field.'"', false)
                ->assertSee('name="'.$field.'" type="password"', false)
                ->assertSee('type="button" aria-controls="'.$field.'"', false);
        }
        $this->assertSame(2, substr_count($response->getContent(), 'required autocomplete="new-password"'));
    }

    public function test_public_entry_points_link_to_company_registration_and_distinguish_sponsorship_declaration(): void
    {
        $registerUrl = route('company.register');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('href="'.$registerUrl.'"', false)
            ->assertSeeText('Register Company')
            ->assertSeeText('Register your company');

        $this->get(route('company.login'))
            ->assertOk()
            ->assertSee('href="'.$registerUrl.'"', false)
            ->assertSeeText('Register Company');
    }

    #[DataProvider('invalidRegistrationPasswords')]
    public function test_registration_rejects_invalid_passwords_without_flashing_them(?string $password, ?string $confirmation, string $errorField): void
    {
        config(['hashing.driver' => 'bcrypt']);
        $payload = $this->companyApplicationData();
        $payload['password'] = $password;
        $payload['password_confirmation'] = $confirmation;

        $response = $this->from(route('company.register'))->post(route('company.register.submit'), $payload);

        $response->assertRedirect(route('company.register'))
            ->assertSessionHasErrors($errorField)
            ->assertSessionMissingInput('password')
            ->assertSessionMissingInput('password_confirmation')
            ->assertSessionHasInput('company_name', $payload['company_name']);
        $this->assertDatabaseMissing('companies', ['name' => $payload['company_name']]);
        $this->assertDatabaseMissing('users', ['email' => $payload['login_email']]);
    }

    public static function invalidRegistrationPasswords(): array
    {
        return [
            'missing password' => [null, self::SYNTHETIC_COORDINATOR_PASSWORD, 'password'],
            'missing confirmation' => [self::SYNTHETIC_COORDINATOR_PASSWORD, null, 'password_confirmation'],
            'mismatched confirmation' => [self::SYNTHETIC_COORDINATOR_PASSWORD, 'DifferentPass!2026#', 'password_confirmation'],
            'short password' => ['Short1!a', 'Short1!a', 'password'],
            'missing uppercase letter' => ['alllowercase123!', 'alllowercase123!', 'password'],
            'missing number' => ['StrongPassword!@#', 'StrongPassword!@#', 'password'],
            'missing symbol' => ['StrongPassword123', 'StrongPassword123', 'password'],
            'over maximum' => ['Aa1!'.str_repeat('a', 125), 'Aa1!'.str_repeat('a', 125), 'password'],
            'over bcrypt byte limit' => ['Aa1!'.str_repeat('é', 35), 'Aa1!'.str_repeat('é', 35), 'password'],
            'bcrypt null byte' => ["StrongPass!2026\0", "StrongPass!2026\0", 'password'],
        ];
    }

    public function test_invalid_submissions_count_toward_the_registration_limit(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('company.register.submit'), [])->assertSessionHasErrors('password');
        }

        $this->from(route('company.register'))->post(route('company.register.submit'), $this->companyApplicationData())
            ->assertRedirect(route('company.register'))
            ->assertSessionHas('errors', fn (ViewErrorBag $errors): bool => str_starts_with($errors->first('registration'), 'Too many registration attempts.'))
            ->assertSessionDoesntHaveErrors('company_name')
            ->assertSessionMissingInput('password')
            ->assertSessionMissingInput('password_confirmation');
    }

    public function test_field_specific_validation_errors_and_malaysian_registration_number_formats(): void
    {
        $invalidPayload = $this->companyApplicationData();
        $invalidPayload['registration_number'] = '@@@###';
        $invalidPayload['company_email'] = 'not-an-email';
        $invalidPayload['company_phone'] = 'not-a-phone';

        $this->from(route('company.register'))->post(route('company.register.submit'), $invalidPayload)
            ->assertRedirect(route('company.register'))
            ->assertSessionHasErrors([
                'registration_number' => 'Enter a valid business registration number.',
                'company_email' => 'Please check the company contact email.',
                'company_phone' => 'Enter a valid company contact number (for example, +60 3-8924 1200).',
            ])
            ->assertSessionDoesntHaveErrors(['company_name', 'registration'])
            ->assertSessionMissingInput('password')
            ->assertSessionMissingInput('password_confirmation');

        // Valid old and new Malaysian business registration number formats are accepted
        foreach ([
            ['Merdeka Safety Engineering Sdn Bhd', '202101012345'],
            ['Klang Valley Transport Sdn Bhd', '202101012346 (1412346-X)'],
            ['Penang Harbour Logistics Sdn Bhd', '123456-X'],
            ['Sabah Highway Consulting Sdn Bhd', 'SA0123456-K'],
            ['Sarawak Road Advisory PLT', 'LLP0012345-LGN'],
        ] as $index => [$companyName, $validRegNo]) {
            RateLimiter::clear('company-register:127.0.0.1');
            $payload = $this->companyApplicationData();
            $payload['company_name'] = $companyName;
            $payload['registration_number'] = $validRegNo;
            $payload['company_email'] = "office{$index}@validformat{$index}.example.test";
            $payload['company_phone'] = '+60 3-8800 '.str_pad((string) (1000 + $index), 4, '0', STR_PAD_LEFT);
            $payload['login_email'] = "rep{$index}@validformat{$index}.example.test";

            $this->post(route('company.register.submit'), $payload)
                ->assertRedirect(route('company.register.pending'));

            $this->assertDatabaseHas('companies', [
                'name' => $payload['company_name'],
                'registration_number' => $validRegNo,
            ]);
        }
    }

    public function test_unavailable_schema_disables_registration_and_rejects_submission(): void
    {
        $connection = DB::connection();
        $connection->getSchemaBuilder();
        $originalGrammar = $connection->getSchemaGrammar();
        $grammar = Mockery::mock(MySqlGrammar::class, [$connection])->makePartial();
        $grammar->shouldReceive('compileTableExists')->withAnyArgs()->andReturn('select 0');
        $connection->setSchemaGrammar($grammar);
        $payload = $this->companyApplicationData();

        try {
            $this->get(route('company.login'))->assertOk()
                ->assertSeeText('Company Portal sign-in and account registration are awaiting activation.')
                ->assertSeeText('Explore Training Programmes')
                ->assertDontSee('Coordinator Login Email')
                ->assertDontSee('href="'.route('company.register').'"', false);
            $this->get(route('company.register'))->assertOk()
                ->assertSeeText('Company registration is temporarily unavailable.')
                ->assertSeeText('Explore Training Programmes')
                ->assertDontSee('name="company_name"', false)
                ->assertDontSee('3. Create Login Password')
                ->assertDontSee('href="'.route('company.login').'"', false);
            $this->get(route('home'))->assertOk()
                ->assertDontSee('href="'.route('company.register').'"', false)
                ->assertDontSee('href="'.route('company.login').'"', false);
            $this->get(route('registration.status'))->assertOk()
                ->assertDontSee('href="'.route('company.register').'"', false)
                ->assertDontSee('href="'.route('company.login').'"', false);
            $this->post(route('company.register.submit'), $payload)->assertServiceUnavailable()
                ->assertSeeText('Company registration is temporarily unavailable.')
                ->assertDontSee($payload['password']);
            $this->get(route('company.register.pending'))->assertRedirect(route('company.register'));
            $this->from(route('company.recovery'))->post(route('company.recovery.submit'), [])->assertSessionHasErrors('identifier');
        } finally {
            $connection->setSchemaGrammar($originalGrammar);
            CompanyCoordinator::flushSchemaCache();
        }

        $this->assertDatabaseMissing('companies', ['name' => $payload['company_name']]);
        $this->assertDatabaseMissing('users', ['email' => $payload['login_email']]);
    }

    public function test_existing_login_email_cannot_attach_to_another_company(): void
    {
        $payload = $this->companyApplicationData();
        $user = User::factory()->create(['email' => $payload['login_email']]);

        $this->from(route('company.register'))->post(route('company.register.submit'), $payload)
            ->assertRedirect(route('company.register'))
            ->assertSessionHasErrors(['registration' => 'We could not complete registration with these details. Please check your representative login email address or contact MIROS Training Secretariat for assistance.'])
            ->assertSessionDoesntHaveErrors(['company_name', 'login_email'])
            ->assertSessionMissingInput('password')
            ->assertSessionMissingInput('password_confirmation');

        $this->assertDatabaseMissing('companies', ['name' => $payload['company_name']]);
        $this->assertDatabaseMissing('company_coordinators', ['user_id' => $user->id]);
        $this->assertSame($user->password, $user->fresh()->password);
    }

    /** @return array<string, string> */
    private function companyApplicationData(): array
    {
        return [
            'company_name' => 'ABC Logistics Sdn Bhd',
            'registration_number' => '202601099111',
            'company_email' => 'training@abclogistics.test',
            'company_phone' => '+60 3-8888 1122',
            'billing_address' => 'Kajang, Selangor',
            'representative_name' => 'Nurul Ain',
            'representative_position' => 'Training Manager',
            'login_email' => 'coord@abclogistics.test',
            'password' => 'StrongPass!2026#Unique',
            'password_confirmation' => 'StrongPass!2026#Unique',
        ];
    }

    public function test_scenarios_1_to_5_company_registration_pending_approval_login_and_rejection(): void
    {
        $payload = $this->companyApplicationData();
        $applicationLogs = [];
        Event::listen(MessageLogged::class, function (MessageLogged $entry) use (&$applicationLogs): void {
            $applicationLogs[] = [$entry->message, $entry->context];
        });
        $response = $this->post(route('company.register.submit'), $payload);

        $response->assertRedirect(route('company.register.pending'))
            ->assertSessionMissingInput('password')
            ->assertSessionMissingInput('password_confirmation');
        $this->get(route('company.register.pending'))
            ->assertOk()
            ->assertSeeText('Company Registration Submitted')
            ->assertSeeText('After approval, you can sign in using the email address and password you created during registration.')
            ->assertSeeText('Go to Company Login')
            ->assertDontSee($payload['password']);

        $company = Company::where('registration_number', '202601099111')->firstOrFail();
        $coordinator = CompanyCoordinator::where('company_id', $company->id)->firstOrFail();
        $user = $coordinator->user;
        $audit = AuditLog::where('event', 'company_account.registered_pending_approval')->where('subject_id', $coordinator->id)->firstOrFail();
        $this->assertSame($payload['login_email'], $user->email);
        $this->assertTrue(Hash::check($payload['password'], $user->password));
        foreach ([$company->getAttributes(), $coordinator->getAttributes(), $user->getAttributes(), $audit->getAttributes(), $applicationLogs] as $record) {
            $encoded = json_encode($record, JSON_THROW_ON_ERROR);
            $this->assertStringNotContainsString($payload['password'], $encoded);
            $this->assertStringNotContainsString('password_confirmation', $encoded);
        }

        // 2. Pending company approval: cannot log in yet
        $this->assertSame(CompanyVerificationStatus::PendingVerification, $company->verification_status);
        $this->assertSame(CompanyCoordinatorStatus::PendingApproval, $coordinator->status);

        $pendingLogin = $this->post(route('company.login.submit'), [
            'email' => 'coord@abclogistics.test',
            'password' => $payload['password'],
        ]);
        $pendingLogin->assertSessionHasErrors('email');
        $this->assertGuest('company');
        foreach (['company.dashboard', 'company.employees.index', 'company.registrations.history', 'company.certificates.index'] as $route) {
            $this->get(route($route))->assertRedirect(route('company.login'));
        }

        // 3. Authorized MIROS staff approval
        $staff = $this->createStaffAdmin();
        CompanyAccountService::approveCoordinator($coordinator, $staff, 'authorization_letter', 'Verified letter.');

        $company->refresh();
        $coordinator->refresh();
        $this->assertSame(CompanyVerificationStatus::Verified, $company->verification_status);
        $this->assertSame(CompanyCoordinatorStatus::Approved, $coordinator->status);

        $this->post(route('company.login.submit'), [
            'email' => $payload['login_email'],
            'password' => 'an incorrect passphrase',
        ])->assertSessionHasErrors('email');
        $this->assertGuest('company');

        // 4. Approved coordinator login succeeds & dashboard loads with security headers
        $approvedLogin = $this->post(route('company.login.submit'), [
            'email' => 'coord@abclogistics.test',
            'password' => $payload['password'],
        ]);
        $approvedLogin->assertRedirect(route('company.dashboard'));
        $this->assertAuthenticatedAs($coordinator->user, 'company');
        $this->assertGuest('web');
        $this->get('/admin/companies')->assertRedirect(route('filament.admin.auth.login'));

        $dashboard = $this->actingAs($coordinator->user, 'company')->get(route('company.dashboard'));
        $dashboard->assertOk()
            ->assertSee('ABC Logistics Sdn Bhd')
            ->assertSee('All Employees')
            ->assertSee('Employee Certificates')
            ->assertHeader('Cache-Control', 'no-store, private');

        // 5. Rejected company login restrictions
        $rejectedApp = CompanyAccountService::registerCompanyAccount([
            'company_name' => 'Unverified Corp Sdn Bhd',
            'registration_number' => '202601077777',
            'company_email' => 'info@unverifiedcorp.test',
            'company_phone' => '+60 3-1111 2222',
            'representative_name' => 'Rejected Rep',
            'representative_position' => 'Officer',
            'login_email' => 'rep@unverifiedcorp.test',
            'password' => self::SYNTHETIC_COORDINATOR_PASSWORD,
        ]);
        CompanyAccountService::rejectCoordinator($rejectedApp['coordinator'], $staff, 'Invalid corporate documentation.', alsoRejectPendingCompany: true);

        $sessionId = session()->getId();
        $this->post(route('company.logout'))->assertRedirect(route('company.login'));
        $this->assertNotSame($sessionId, session()->getId());
        $this->assertGuest('company');
        $rejectedLogin = $this->post(route('company.login.submit'), [
            'email' => 'rep@unverifiedcorp.test',
            'password' => self::SYNTHETIC_COORDINATOR_PASSWORD,
        ]);
        $rejectedLogin->assertSessionHasErrors('email');
        $this->assertGuest('company');
    }

    public function test_scenario_24_duplicate_company_registration_prevented_and_never_auto_approved(): void
    {
        $existing = $this->createApprovedCompanyAccount('Alpha Fleet Sdn Bhd', '202401055500', 'hr@alphafleet.test');

        // Strong match by canonical SSM number blocked beside registration_number without leaking private info
        $dupSsm = $this->post(route('company.register.submit'), [
            'company_name' => 'Distinct Logistics Holdings Sdn Bhd',
            'registration_number' => '202401055500 (55500-A)',
            'company_email' => 'second@distinctlogistics.test',
            'company_phone' => '+60 3-4444 5555',
            'representative_name' => 'Imposter Rep',
            'representative_position' => 'Coordinator',
            'login_email' => 'imposter@distinctlogistics.test',
            'password' => self::SYNTHETIC_COORDINATOR_PASSWORD,
            'password_confirmation' => self::SYNTHETIC_COORDINATOR_PASSWORD,
        ]);
        $dupSsm->assertSessionHasErrors(['registration_number' => 'This business registration number may already be registered. Request access to the existing company instead.'])
            ->assertSessionDoesntHaveErrors('company_name');
        $this->assertSame(1, Company::where('canonical_registration_number', '202401055500')->count());

        // Strong match by normalized company name blocked beside company_name
        $dupName = $this->post(route('company.register.submit'), [
            'company_name' => 'ALPHA FLEET SDN. BHD.',
            'registration_number' => '',
            'company_email' => 'office@anotherfleet.test',
            'company_phone' => '+60 3-4444 6666',
            'representative_name' => 'Duplicate Name Rep',
            'representative_position' => 'Coordinator',
            'login_email' => 'dupname@anotherfleet.test',
            'password' => self::SYNTHETIC_COORDINATOR_PASSWORD,
            'password_confirmation' => self::SYNTHETIC_COORDINATOR_PASSWORD,
        ]);
        $dupName->assertSessionHasErrors(['company_name' => 'This organization may already be registered. Request access to the existing company instead.'])
            ->assertSessionDoesntHaveErrors('registration_number');

        // Similar company name (branch/subsidiary) is NOT treated as conclusive identical entity:
        // without confirmation checkbox, prompts beside acknowledge_possible_duplicate; with checkbox, succeeds for staff review.
        $similarPayload = [
            'company_name' => 'Alpha Fleet Penang Sdn Bhd',
            'registration_number' => '202601088887',
            'company_email' => 'penang@alphafleet-penang.test',
            'company_phone' => '+60 4-6666 7777',
            'representative_name' => 'Penang Officer',
            'representative_position' => 'HR Exec',
            'login_email' => 'penang@alphafleet-penang.test',
            'password' => self::SYNTHETIC_COORDINATOR_PASSWORD,
            'password_confirmation' => self::SYNTHETIC_COORDINATOR_PASSWORD,
        ];
        $this->post(route('company.register.submit'), $similarPayload)
            ->assertSessionHasErrors('acknowledge_possible_duplicate')
            ->assertSessionDoesntHaveErrors('company_name');

        // Matching corporate email domain with a distinct company name NEVER auto-approves
        $domainMatch = $this->post(route('company.register.submit'), [
            'company_name' => 'Beta Transport Branch Sdn Bhd',
            'registration_number' => '202601088888',
            'company_email' => 'branch@alphafleet.test',
            'company_phone' => '+60 3-6666 7777',
            'representative_name' => 'Branch Officer',
            'representative_position' => 'HR Exec',
            'login_email' => 'branch@alphafleet.test',
            'password' => self::SYNTHETIC_COORDINATOR_PASSWORD,
            'password_confirmation' => self::SYNTHETIC_COORDINATOR_PASSWORD,
            'acknowledge_possible_duplicate' => '1',
        ]);
        $domainMatch->assertRedirect(route('company.register.pending'));

        $branchCompany = Company::where('registration_number', '202601088888')->firstOrFail();
        $this->assertSame(CompanyVerificationStatus::PendingVerification, $branchCompany->verification_status);
        $this->assertTrue((bool) $branchCompany->duplicate_review_flag);
        $this->assertSame($existing['company']->id, $branchCompany->duplicate_of_company_id);
    }

    public function test_scenarios_6_and_7_add_edit_employees_csv_import_and_no_name_only_merge(): void
    {
        $account = $this->createApprovedCompanyAccount('Meridian Logistics Sdn Bhd', '202501011223', 'hr@meridian.test');

        // 6. Add employee
        $this->actingAs($account['user'], 'company')
            ->post(route('company.employees.store'), [
                'full_name' => 'Ahmad Razak',
                'email' => 'ahmad.razak@meridian.test',
                'phone' => '0123456789',
                'id_number' => '900101105555',
                'job_title' => 'Senior Driver',
                'department' => 'Fleet Operations',
                'employee_code' => 'EMP-001',
            ])
            ->assertRedirect(route('company.employees.index'));

        // Adding another person with the SAME NAME but different email & ID must NOT merge them
        $this->actingAs($account['user'], 'company')
            ->post(route('company.employees.store'), [
                'full_name' => 'Ahmad Razak',
                'email' => 'ahmad.razak.jr@meridian.test',
                'phone' => '0198887777',
                'id_number' => '950505106666',
                'job_title' => 'Safety Officer',
                'department' => 'HSE',
                'employee_code' => 'EMP-002',
            ])
            ->assertRedirect(route('company.employees.index'));

        $this->assertSame(2, CompanyEmployee::where('company_id', $account['company']->id)->count());
        $this->assertSame(2, Participant::where('full_name', 'Ahmad Razak')->count());

        // 7. Edit employee
        $emp = CompanyEmployee::where('employee_code', 'EMP-001')->firstOrFail();
        $this->actingAs($account['user'], 'company')
            ->put(route('company.employees.update', $emp), [
                'full_name' => 'Ahmad Razak Bin Ismail',
                'email' => 'ahmad.razak@meridian.test',
                'phone' => '0123456789',
                'job_title' => 'Lead Fleet Supervisor',
                'department' => 'Logistics HQ',
                'employee_code' => 'EMP-001',
            ])
            ->assertRedirect(route('company.employees.index'));

        $emp->refresh();
        $this->assertSame('Lead Fleet Supervisor', $emp->job_title);
        $this->assertSame('Ahmad Razak Bin Ismail', $emp->participant->full_name);

        // Validated CSV import
        $csvContent = "full_name,email,phone,id_number,job_title,department,employee_code\n"
            ."Siti Aminah,siti@meridian.test,0134445555,910202104444,Coordinator,HR,EMP-003\n"
            ."Bala Subramaniam,bala@meridian.test,0145556666,890303103333,Technician,Maintenance,EMP-004\n";
        $csvFile = UploadedFile::fake()->createWithContent('employees.csv', $csvContent);

        $this->actingAs($account['user'], 'company')
            ->post(route('company.employees.import-csv'), ['csv_file' => $csvFile])
            ->assertRedirect(route('company.employees.index'));

        $this->assertSame(4, CompanyEmployee::where('company_id', $account['company']->id)->active()->count());
    }

    public function test_scenarios_8_9_10_annual_multi_employee_training_reusing_company_and_participants(): void
    {
        $account = $this->createApprovedCompanyAccount('ABC Annual Logistics Sdn Bhd', '202601033445', 'coord@abcannual.test');
        $company = $account['company'];
        $user = $account['user'];
        $staff = $this->createStaffAdmin();

        $emp1 = CompanyEmployeeService::addEmployee($company, [
            'full_name' => 'Farah Nadia',
            'email' => 'farah@abcannual.test',
            'id_number' => '920101101111',
            'job_title' => 'Driver',
            'department' => 'Ops',
        ], $user);
        $emp2 = CompanyEmployeeService::addEmployee($company, [
            'full_name' => 'Hafizuddin Ali',
            'email' => 'hafiz@abcannual.test',
            'id_number' => '930202102222',
            'job_title' => 'Driver',
            'department' => 'Ops',
        ], $user);

        $participantCountBefore = Participant::count();
        $companyCountBefore = Company::count();

        // Year 1 (2026) registration — 2 employees
        $sessionYear1 = $this->createPublishedSession(capacity: 20, feeCents: 0, daysAhead: 20);
        $this->actingAs($user, 'company')
            ->post(route('company.trainings.register.submit'), [
                'training_session_id' => $sessionYear1->id,
                'employee_ids' => [$emp1->id, $emp2->id],
                'terms_accepted' => '1',
                'notes' => 'Year 1 Defensive Driving Cohort',
            ])
            ->assertRedirect(route('company.registrations.upcoming'));

        $reg1 = Registration::where('company_id', $company->id)->where('training_session_id', $sessionYear1->id)->firstOrFail();
        $this->assertSame(RegistrationStatus::AwaitingApproval, $reg1->status);
        $this->assertSame(2, $reg1->seat_count);
        $this->completeAndIssueCertificate($reg1, $staff);

        // Year 2 (2027) registration — reuse the SAME company & employee roster
        $sessionYear2 = $this->createPublishedSession(capacity: 20, feeCents: 35000, daysAhead: 400);
        $this->actingAs($user, 'company')
            ->post(route('company.trainings.register.submit'), [
                'training_session_id' => $sessionYear2->id,
                'employee_ids' => [$emp1->id, $emp2->id],
                'terms_accepted' => '1',
                'notes' => 'Year 2 Refresher Cohort',
            ])
            ->assertRedirect(route('company.registrations.upcoming'));

        // Zero duplicate Company or global Participant rows created!
        $this->assertSame($companyCountBefore, Company::count());
        $this->assertSame($participantCountBefore, Participant::count());
        $this->assertSame(2, Registration::where('company_id', $company->id)->count());
        $this->assertSame(2, Certificate::whereIn('participant_id', [$emp1->participant_id, $emp2->participant_id])->count());

        // 10. Company accesses authorized training history across both cohorts
        $this->actingAs($user, 'company')
            ->get(route('company.registrations.history'))
            ->assertOk()
            ->assertSee($reg1->reference);
    }

    public function test_scenarios_13_14_15_authorized_downloads_bulk_zip_and_strict_cross_company_denial(): void
    {
        Storage::fake('local');
        $staff = $this->createStaffAdmin();

        $companyA = $this->createApprovedCompanyAccount('Company Alpha Sdn Bhd', '202601010001', 'hr@alpha.test');
        $companyB = $this->createApprovedCompanyAccount('Company Beta Sdn Bhd', '202601020002', 'hr@beta.test');

        $empA1 = CompanyEmployeeService::addEmployee($companyA['company'], [
            'full_name' => 'Alpha Employee One',
            'email' => 'one@alpha.test',
            'id_number' => '900101011001',
        ], $companyA['user']);
        $empA2 = CompanyEmployeeService::addEmployee($companyA['company'], [
            'full_name' => 'Alpha Employee Two',
            'email' => 'two@alpha.test',
            'id_number' => '900101011002',
        ], $companyA['user']);

        // Also link the SAME person (empA1) as an active employee of Company B later!
        // Company B MUST STILL BE DENIED access to certificates sponsored by Company A!
        $empInB = CompanyEmployeeService::addEmployee($companyB['company'], [
            'full_name' => 'Alpha Employee One',
            'email' => 'one@alpha.test',
            'id_number' => '900101011001',
        ], $companyB['user']);
        $this->assertNotSame($empA1->participant_id, $empInB->participant_id);
        $this->assertSame($companyA['company']->id, $empA1->participant->fresh()->company_id);

        $session = $this->createPublishedSession(capacity: 20, feeCents: 0);
        $regA = CompanyPortalBookingService::registerEmployees(
            $companyA['coordinator'],
            $session,
            [$empA1->id, $empA2->id],
            termsAccepted: true
        );
        [$cert1, $cert2] = $this->completeAndIssueCertificate($regA, $staff);

        // 13. Authorized single PDF download by Company A
        $singleResp = $this->actingAs($companyA['user'], 'company')
            ->get(route('company.certificates.download', $cert1));
        $singleResp->assertOk();
        $singleResp->assertHeader('Content-Type', 'application/pdf');

        // 14. Authorized bulk ZIP download by Company A
        $zipResp = $this->actingAs($companyA['user'], 'company')
            ->post(route('company.certificates.download-zip'), [
                'certificate_ids' => [$cert1->id, $cert2->id],
            ]);
        $zipResp->assertOk();
        $zipResp->assertHeader('Content-Type', 'application/zip');

        $zipPath = $zipResp->baseResponse->getFile()->getPathname();
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($zipPath) === true);
        $this->assertSame(2, $zip->numFiles);
        $zip->close();

        // 15. Cross-organization access DENIED across all endpoints for Company B!
        $this->actingAs($companyB['user'], 'company')
            ->get(route('company.certificates.download', $cert1))
            ->assertForbidden();

        $this->actingAs($companyB['user'], 'company')
            ->post(route('company.certificates.download-zip'), ['certificate_ids' => [$cert1->id]])
            ->assertForbidden();

        $this->actingAs($companyB['user'], 'company')
            ->get(route('company.employees.show', $empA1))
            ->assertForbidden();

        $this->actingAs($companyB['user'], 'company')
            ->get(route('company.employees.edit', $empA1))
            ->assertForbidden();

        $this->actingAs($companyB['user'], 'company')
            ->delete(route('company.employees.destroy', $empA1))
            ->assertForbidden();

        // Company B viewing its own shared employee record must NOT see Company A's certificate!
        $this->actingAs($companyB['user'], 'company')
            ->get(route('company.employees.show', $empInB))
            ->assertOk()
            ->assertDontSee($cert1->number);
    }

    public function test_scenarios_16_to_22_employee_removal_modal_preservation_former_restrictions_and_revocation(): void
    {
        Storage::fake('local');
        $staff = $this->createStaffAdmin();
        $account = $this->createApprovedCompanyAccount('SafeRoad Haulage Sdn Bhd', '202601044556', 'hr@saferoad.test');
        $company = $account['company'];
        $user = $account['user'];

        $empWithCert = CompanyEmployeeService::addEmployee($company, [
            'full_name' => 'Zulhilmi Hassan',
            'email' => 'zul@saferoad.test',
            'id_number' => '880808108888',
        ], $user);

        $empWithoutCert = CompanyEmployeeService::addEmployee($company, [
            'full_name' => 'Mei Ling Tan',
            'email' => 'meiling@saferoad.test',
            'id_number' => '940404104444',
        ], $user);

        $session = $this->createPublishedSession(capacity: 10, feeCents: 0);
        $reg = CompanyPortalBookingService::registerEmployees(
            $account['coordinator'],
            $session,
            [$empWithCert->id],
            termsAccepted: true
        );
        [$cert] = $this->completeAndIssueCertificate($reg, $staff);
        $recordedPayment = Payment::factory()->for($reg)->create();

        // 17. Certificate warning modal & exact required copy present on Active Employees page
        $employeesPage = $this->actingAs($user, 'company')->get(route('company.employees.index'));
        $employeesPage->assertOk()
            ->assertSee('Delete Employee')
            ->assertSee('Remove Employee?')
            ->assertSee("You are about to remove this employee from your company's active employee list.", false)
            ->assertSee('This employee has training certificates available')
            ->assertSee('Please download any certificates your company is authorized to retain before proceeding.')
            ->assertSee('Historical training records and certificates will remain securely stored in MIROS Training Portal.')
            ->assertSee('Download Certificates')
            ->assertSee('Cancel')
            ->assertSee('Remove Employee');

        // 19. Cancellation (modal close without DELETE request) leaves employee active
        $this->assertSame(CompanyEmployeeStatus::Active, $empWithCert->fresh()->status);

        // Modal's Download Certificates endpoint works before removal
        $this->actingAs($user, 'company')
            ->get(route('company.employees.certificates.download', $empWithCert))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        // 16. Remove employee WITH certificates
        $this->actingAs($user, 'company')
            ->delete(route('company.employees.destroy', $empWithCert), ['removal_reason' => 'Resigned end of contract'])
            ->assertRedirect(route('company.employees.index'));

        // Duplicate removal request prevented cleanly
        $this->actingAs($user, 'company')
            ->delete(route('company.employees.destroy', $empWithCert))
            ->assertSessionHas('error');

        // 18. Remove employee WITHOUT certificates
        $this->actingAs($user, 'company')
            ->delete(route('company.employees.destroy', $empWithoutCert))
            ->assertRedirect(route('company.employees.index'));

        // 20. ALL historical records preserved after removal!
        $empWithCert->refresh();
        $this->assertSame(CompanyEmployeeStatus::Former, $empWithCert->status);
        $this->assertNotNull($empWithCert->ended_at);
        $this->assertDatabaseHas('participants', ['id' => $empWithCert->participant_id]);
        $this->assertDatabaseHas('registrations', ['id' => $reg->id]);
        $this->assertDatabaseHas('registration_participants', ['registration_id' => $reg->id, 'participant_id' => $empWithCert->participant_id]);
        $this->assertModelExists($recordedPayment);
        $this->assertDatabaseHas('certificates', ['id' => $cert->id]);
        $this->assertTrue(Storage::disk('local')->exists($cert->file_path));
        $this->assertDatabaseHas('audit_logs', ['event' => 'company_employee.removed', 'subject_id' => $empWithCert->id]);

        // 21. Former employee access restrictions & visibility in Former Employees
        $this->actingAs($user, 'company')
            ->get(route('company.employees.former'))
            ->assertOk()
            ->assertSee('Zulhilmi Hassan')
            ->assertSee('Mei Ling Tan');

        $this->actingAs($user, 'company')
            ->get(route('company.employees.edit', $empWithCert))
            ->assertForbidden();

        $nextSession = $this->createPublishedSession(capacity: 10, feeCents: 20000, daysAhead: 60);
        $this->actingAs($user, 'company')
            ->post(route('company.trainings.register.submit'), [
                'training_session_id' => $nextSession->id,
                'employee_ids' => [$empWithCert->id],
                'terms_accepted' => '1',
            ])
            ->assertSessionHasErrors('employee_ids');

        // Reversibility: authorized restoration reinstates active roster status
        $this->actingAs($user, 'company')
            ->post(route('company.employees.restore', $empWithCert), ['reason' => 'Employment independently reconfirmed.'])
            ->assertRedirect(route('company.employees.index'));
        $this->assertSame(CompanyEmployeeStatus::Active, $empWithCert->fresh()->status);

        // 22. Certificate revocation handling
        CertificateEligibilityService::revokeCertificate($cert, $staff, 'Post-audit review failed');
        $cert->refresh();

        $this->actingAs($user, 'company')
            ->get(route('company.certificates.download', $cert))
            ->assertSessionHas('error');

        $this->actingAs($user, 'company')
            ->post(route('company.certificates.download-zip'), ['certificate_ids' => [$cert->id]])
            ->assertSessionHas('error');

        $this->get(route('certificates.verify', ['verificationToken' => $cert->verification_token]))
            ->assertOk()
            ->assertSee('Revoked');
    }

    public function test_twenty_person_corporate_payment_request_uses_stored_price_and_approved_status(): void
    {
        $account = $this->createApprovedCompanyAccount('Fictional West', '202601020039', 'primary@west.test');
        $employees = [];
        foreach (range(1, 21) as $n) {
            $employees[] = CompanyEmployeeService::addEmployee($account['company'], [
                'full_name' => "Synthetic person {$n}", 'email' => "employee{$n}@west.test",
            ], $account['user'])->id;
        }
        $session = $this->createPublishedSession(20, 45000);
        $this->actingAs($account['user'], 'company')->post(route('company.trainings.register.submit'), [
            'training_session_id' => $session->id, 'employee_ids' => $employees, 'terms_accepted' => '1',
        ])->assertSessionHasErrors('employee_ids');
        $employees = array_slice($employees, 0, 20);
        $booking = CompanyPortalBookingService::registerEmployees($account['coordinator'], $session, $employees, true);
        $this->assertSame(900000, $booking->total_cents);
        $url = route('company.registrations.payment', $booking->reference);
        $this->actingAs($account['user'], 'company')->get($url)->assertOk()->assertSee('Awaiting company approval');
        $this->post(route('company.registrations.decision', $booking->reference), ['decision' => 'approve'])->assertForbidden();
        $this->put(route('company.coordinators.booking-permissions', $account['coordinator']), ['self_approve' => '1'])->assertRedirect();
        $this->post(route('company.registrations.decision', $booking->reference), ['decision' => 'approve'])->assertRedirect($url);
        $session->update(['fee_cents' => 10000]);
        $this->get($url)->assertOk()->assertSee('9,000.00')->assertSee('Download invoice');
        $this->post(route('company.registrations.checkout', $booking->reference))->assertForbidden();
        $this->get(route('company.registrations.invoice', $booking->reference))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertSame('issued', $booking->fresh()->companyInvoice->status);
        $this->assertSame(900000, $booking->fresh()->companyInvoice->total_cents);
        $this->assertSame('held', $booking->fresh()->seatReservation->status->value);
        $second = $this->createPublishedSession(20, 40000, 400);
        $repeat = CompanyPortalBookingService::registerEmployees($account['coordinator'], $second, $employees, true);
        $this->assertSame(20, $repeat->registrationParticipants()->count());
        $this->assertSame(800000, $repeat->total_cents);
        $other = $this->createApprovedCompanyAccount('Fictional South', '202601020049', 'primary@south.test');
        $this->actingAs($other['user'], 'company')->get($url)->assertNotFound();
        $this->get(route('company.registrations.invoice', $booking->reference))->assertNotFound();
        $this->get(route('company.registrations.receipt', $booking->reference))->assertNotFound();
    }

    public function test_company_approval_hold_expires_and_releases_capacity_without_creating_an_invoice(): void
    {
        $account = $this->createApprovedCompanyAccount('Fictional Expiry', '202601020409', 'primary@expiry.test');
        $employee = CompanyEmployeeService::addEmployee($account['company'], [
            'full_name' => 'Synthetic Employee', 'email' => 'employee@expiry.test',
        ], $account['user']);
        $session = $this->createPublishedSession(capacity: 1);
        $booking = CompanyPortalBookingService::registerEmployees($account['coordinator'], $session, [$employee->id], true);

        $this->assertSame(0, $session->fresh()->availableSeats());
        $this->travel(49)->hours();
        $this->assertSame(1, $session->fresh()->availableSeats());
        $this->assertSame(1, BookingService::expireHeldReservations());
        $this->assertSame(RegistrationStatus::Cancelled, $booking->fresh()->status);
        $this->assertSame('expired', $booking->fresh()->seatReservation->status->value);
        $this->assertNull($booking->fresh()->companyInvoice);
    }

    public function test_company_sign_in_resumes_the_selected_training_session(): void
    {
        $account = $this->createApprovedCompanyAccount('Fictional Sign-In Co', '202601020429', 'primary@company-journey.test');
        $session = $this->createPublishedSession();
        $destination = route('company.trainings.register-session', $session);

        $this->get($destination)->assertRedirect(route('company.login'));
        $this->post(route('company.login.submit'), [
            'email' => $account['user']->email, 'password' => self::SYNTHETIC_COORDINATOR_PASSWORD,
        ])->assertRedirect($destination);
        $this->get($destination)->assertOk();
    }

    public function test_authorized_company_rejection_records_a_reason_and_releases_the_hold(): void
    {
        $account = $this->createApprovedCompanyAccount('Fictional Decision Co', '202601020419', 'primary@decisions.test');
        $account['coordinator']->update(['booking_permissions' => ['self_approve' => true]]);
        $employee = CompanyEmployeeService::addEmployee($account['company'], [
            'full_name' => 'Synthetic Trainee', 'email' => 'employee@decisions.test',
        ], $account['user']);
        $session = $this->createPublishedSession(capacity: 1);
        $booking = CompanyPortalBookingService::registerEmployees($account['coordinator'], $session, [$employee->id], true);
        $decision = route('company.registrations.decision', $booking->reference);

        $this->actingAs($account['user'], 'company')->post($decision, ['decision' => 'reject'])->assertSessionHasErrors('reason');
        $this->post($decision, ['decision' => 'reject', 'reason' => 'Approval declined by department.'])->assertRedirect();
        $this->assertSame(RegistrationStatus::Rejected, $booking->fresh()->status);
        $this->assertSame('Approval declined by department.', $booking->fresh()->rejection_reason);
        $this->assertSame(1, $session->fresh()->availableSeats());
        $this->assertNull($booking->fresh()->companyInvoice);
    }

    public function test_postponement_preserves_cohort_and_blocks_approval_until_rescheduled(): void
    {
        $account = $this->createApprovedCompanyAccount('Fictional Valley', '202601020059', 'primary@valley.test');
        $employee = CompanyEmployeeService::addEmployee($account['company'], ['full_name' => 'Synthetic Worker', 'email' => 'person@valley.test'], $account['user']);
        $session = $this->createPublishedSession();
        $booking = CompanyPortalBookingService::registerEmployees($account['coordinator'], $session, [$employee->id], true);
        $staff = $this->createStaffAdmin();
        $payment = $booking->latestPayment?->getRawOriginal();
        app(UpdateTrainingSessionSchedule::class)->handle($session, [
            'status' => SessionStatus::Postponed, 'starts_at' => $session->starts_at->addWeek(),
            'ends_at' => $session->ends_at->addWeek(), 'status_note' => 'Venue closure',
        ], $staff);
        $this->assertSame($payment, $booking->fresh()->latestPayment?->getRawOriginal());
        $this->assertSame(1, $booking->registrationParticipants()->count());
        $this->assertDatabaseHas('audit_logs', ['event' => 'session.schedule_changed', 'user_id' => $staff->id, 'subject_id' => $session->id]);
        $change = AuditLog::pendingScheduleFollowUp()->where('subject_id', $session->id)->sole();
        app(UpdateTrainingSessionSchedule::class)->completeFollowUp($session, $change->id, $staff, 'Sponsor contacted using the approved directory.');
        $this->assertFalse(AuditLog::pendingScheduleFollowUp()->whereKey($change->id)->exists());
        $this->expectException(BookingException::class);
        $account['coordinator']->update(['booking_permissions' => ['self_approve' => true]]);
        BookingService::approve($booking, $account['user'], companyApprover: $account['coordinator']);
    }

    public function test_verified_primary_succession_revokes_departing_access(): void
    {
        $account = $this->createApprovedCompanyAccount('Fictional Plain', '202601020069', 'primary@plain.test');
        $staff = $this->createStaffAdmin();
        $new = CompanyAccountService::addCoordinator($account['company'], ['name' => 'Successor', 'email' => 'new@plain.test',
            'position' => 'Training lead', 'role' => 'coordinator', 'password' => 'Synthetic!Pass2026'], $staff, true, 'phone_callback');
        CompanyAccountService::transferPrimary($new, $account['coordinator']->id, $staff, 'Verified via official switchboard');
        $this->assertSame(CompanyCoordinatorRole::PrimaryCoordinator, $new->fresh()->role);
        $this->assertTrue($account['coordinator']->fresh()->isSuspended());
        $this->actingAs($account['user'], 'company')->get(route('company.dashboard'))->assertRedirect(route('company.login'));
        $this->assertDatabaseHas('audit_logs', ['event' => 'company_account.primary_transferred', 'subject_id' => $new->id, 'user_id' => $staff->id]);
    }

    public function test_former_roster_entry_requires_explicit_authorized_restoration_with_reason(): void
    {
        $account = $this->createApprovedCompanyAccount('Fictional North', '202601020019', 'primary@north.test');
        $data = ['full_name' => 'Synthetic Employee', 'email' => 'roster@north.test'];
        $employee = CompanyEmployeeService::addEmployee($account['company'], $data, $account['user']);
        CompanyEmployeeService::removeEmployee($employee, $account['company'], $account['user'], 'Employment ended');
        $account['coordinator']->update(['role' => CompanyCoordinatorRole::Coordinator]);
        $this->actingAs($account['user'], 'company')
            ->post(route('company.employees.store'), $data);
        $this->assertSame(CompanyEmployeeStatus::Former, $employee->fresh()->status);
        $this->post(route('company.employees.restore', $employee), ['reason' => 'Rejoined'])->assertForbidden();
        $account['coordinator']->update(['role' => CompanyCoordinatorRole::PrimaryCoordinator]);
        $this->post(route('company.employees.restore', $employee))->assertSessionHasErrors('reason');
        $this->post(route('company.employees.restore', $employee), ['reason' => 'Rejoined after verification'])
            ->assertRedirect(route('company.employees.index'));
        $this->assertDatabaseHas('audit_logs', ['event' => 'company_employee.restored', 'user_id' => $account['user']->id,
            'subject_id' => $employee->id, 'metadata->notes' => 'Rejoined after verification']);
    }

    public function test_reapproval_requires_an_independent_sign_in_after_suspension(): void
    {
        $account = $this->createApprovedCompanyAccount('Fictional East', '202601020029', 'primary@east.test');
        $this->post(route('company.login.submit'), ['email' => $account['user']->email, 'password' => self::SYNTHETIC_COORDINATOR_PASSWORD])
            ->assertRedirect(route('company.dashboard'));
        $staff = $this->createStaffAdmin();
        CompanyAccountService::suspendCoordinator($account['coordinator'], $staff, 'Representative changed');
        CompanyAccountService::approveCoordinator($account['coordinator'], $staff, 'ssm_certificate', 'Representative reverified');
        $this->get(route('company.dashboard'))->assertRedirect(route('company.login'));
        $this->assertGuest('company');
    }

    public function test_employee_substitution_is_policy_gated_by_default_and_preserves_seats_and_payments_when_enabled(): void
    {
        $account = $this->createApprovedCompanyAccount('Fictional Substitute Co', '202601020079', 'primary@subco.test');
        $other = $this->createApprovedCompanyAccount('Fictional Outsider Co', '202601020089', 'primary@outsider.test');
        $emp1 = CompanyEmployeeService::addEmployee($account['company'], ['full_name' => 'Outgoing One', 'email' => 'out1@subco.test'], $account['user']);
        $emp2 = CompanyEmployeeService::addEmployee($account['company'], ['full_name' => 'Staying Two', 'email' => 'stay2@subco.test'], $account['user']);
        $replacement = CompanyEmployeeService::addEmployee($account['company'], ['full_name' => 'Incoming Three', 'email' => 'in3@subco.test'], $account['user']);
        $outsiderEmp = CompanyEmployeeService::addEmployee($other['company'], ['full_name' => 'Foreign Worker', 'email' => 'fw@outsider.test'], $other['user']);

        $session = $this->createPublishedSession(capacity: 10, feeCents: 45000, daysAhead: 14);
        $booking = CompanyPortalBookingService::registerEmployees($account['coordinator'], $session, [$emp1->id, $emp2->id], true);
        $originalPayment = $booking->latestPayment?->getRawOriginal();

        // 1. Policy-gated disabled by default: route returns 403 and service throws BookingException
        $this->actingAs($account['user'], 'company')
            ->post(route('company.registrations.substitute', $booking->reference), [
                'outgoing_employee_id' => $emp1->id,
                'incoming_employee_id' => $replacement->id,
                'reason' => 'Medical leave',
            ])
            ->assertForbidden();

        try {
            CompanyPortalBookingService::substituteEmployee($account['coordinator'], $booking, $emp1->id, $replacement->id, 'Medical leave');
            $this->fail('Substitution must remain blocked while policy gate is disabled.');
        } catch (BookingException $e) {
            $this->assertStringContainsString('policy activation', $e->getMessage());
        }

        // 2. When policy gate is enabled in isolated test: cross-company and already-enrolled employees are rejected
        config(['training.employee_substitution_enabled' => true, 'training.employee_substitution_cutoff_hours' => 48]);

        try {
            CompanyPortalBookingService::substituteEmployee($account['coordinator'], $booking, $emp1->id, $outsiderEmp->id, 'Cross-tenant attempt');
            $this->fail('Cross-company employee substitution must fail.');
        } catch (BookingException) {
        }

        try {
            CompanyPortalBookingService::substituteEmployee($account['coordinator'], $booking, $emp1->id, $emp2->id, 'Duplicate enrollment attempt');
            $this->fail('Already-enrolled employee substitution must fail.');
        } catch (BookingException $e) {
            $this->assertStringContainsString('already has an active registration', $e->getMessage());
        }

        // 3. Valid authorized substitution preserves seat count (2), payment record, and audits original + replacement
        $this->actingAs($account['user'], 'company')
            ->post(route('company.registrations.substitute', $booking->reference), [
                'outgoing_employee_id' => $emp1->id,
                'incoming_employee_id' => $replacement->id,
                'reason' => 'Assigned to urgent site audit',
            ])
            ->assertSessionHas('status');

        $booking->refresh();
        $this->assertSame(2, $booking->seat_count);
        $this->assertSame(2, $booking->registrationParticipants()->count());
        $this->assertSame($originalPayment, $booking->fresh()->latestPayment?->getRawOriginal());
        $this->assertDatabaseHas('registration_participants', [
            'registration_id' => $booking->id,
            'participant_id' => $replacement->participant_id,
        ]);
        $this->assertDatabaseMissing('registration_participants', [
            'registration_id' => $booking->id,
            'participant_id' => $emp1->participant_id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'registration.employee_substituted',
            'subject_id' => $booking->id,
            'metadata->outgoing_participant_id' => $emp1->participant_id,
            'metadata->incoming_participant_id' => $replacement->participant_id,
        ]);
    }

    #[DataProvider('companyMfaStates')]
    public function test_company_sign_in_uses_the_company_dashboard_after_visiting_the_staff_workspace(bool $mfaEnabled): void
    {
        $email = 'coordinator@separate-guards.test';
        $password = self::SYNTHETIC_COORDINATOR_PASSWORD;
        $account = $this->createApprovedCompanyAccount('Separate Guards Logistics', '202601099801', $email, $password);

        if ($mfaEnabled) {
            $secret = TotpService::generateSecret();
            $account['coordinator']->update([
                'mfa_enabled' => true,
                'mfa_secret' => $secret,
                'mfa_confirmed_at' => now(),
            ]);
        }

        $this->get('/admin')->assertRedirect(route('filament.admin.auth.login'));

        $response = $this->post(route('company.login.submit'), compact('email', 'password'));

        if ($mfaEnabled) {
            $response->assertRedirect(route('company.mfa.challenge'));
            $response = $this->post(route('company.mfa.verify'), ['code' => TotpService::currentCode($secret)]);
        }

        $response->assertRedirect(route('company.dashboard'));
        $this->assertAuthenticatedAs($account['user'], 'company');
        $this->assertGuest('web');
    }

    public static function companyMfaStates(): array
    {
        return [
            'password only' => [false],
            'password and TOTP' => [true],
        ];
    }

    public function test_mfa_challenge_and_staff_assisted_recovery_and_role_permissions(): void
    {
        $account = $this->createApprovedCompanyAccount('Secure Fleet Sdn Bhd', '202601099800', 'primary@securefleet.test');
        $staff = $this->createStaffAdmin();

        // Enable TOTP MFA on coordinator
        $secret = TotpService::generateSecret();
        $account['coordinator']->update([
            'mfa_enabled' => true,
            'mfa_secret' => $secret,
            'mfa_confirmed_at' => now(),
        ]);

        // Login redirects to MFA challenge before dashboard access is granted
        $this->post(route('company.login.submit'), [
            'email' => 'primary@securefleet.test',
            'password' => self::SYNTHETIC_COORDINATOR_PASSWORD,
        ])->assertRedirect(route('company.mfa.challenge'));

        // Cannot bypass MFA to reach dashboard
        $this->get(route('company.dashboard'))->assertRedirect(route('company.mfa.challenge'));

        // Valid TOTP code completes MFA and unlocks dashboard
        $validCode = TotpService::currentCode($secret);
        $this->post(route('company.mfa.verify'), ['code' => $validCode])
            ->assertRedirect(route('company.dashboard'));

        $this->get(route('company.dashboard'))->assertOk();

        // Certificate Viewer role is blocked from managing employees or booking training
        $viewer = CompanyAccountService::addCoordinator(
            company: $account['company'],
            data: [
                'name' => 'Audit Viewer',
                'email' => 'viewer@securefleet.test',
                'position' => 'Compliance Clerk',
                'role' => CompanyCoordinatorRole::CertificateViewer->value,
                'password' => self::SYNTHETIC_COORDINATOR_PASSWORD,
            ],
            actor: $staff,
            staffApproved: true,
            verificationMethod: 'authorization_letter'
        );

        $this->actingAs($viewer->user, 'company')
            ->get(route('company.certificates.index'))
            ->assertOk();

        $this->actingAs($viewer->user, 'company')
            ->get(route('company.employees.create'))
            ->assertForbidden();

        $this->actingAs($viewer->user, 'company')
            ->get(route('company.trainings.register'))
            ->assertForbidden();

        // Staff-assisted recovery request (never sends unverified email reset)
        $this->post(route('company.logout'));
        $this->post(route('company.recovery.submit'), [
            'identifier' => 'primary@securefleet.test',
            'company_name' => 'Secure Fleet Sdn Bhd',
            'requester_name' => 'HR Representative',
            'contact_phone' => '+60 3-5555 0100',
            'reason' => 'Lost mobile authenticator device after phone replacement.',
        ])->assertSessionHas('recovery_submitted');

        $this->assertDatabaseHas('company_recovery_requests', [
            'company_coordinator_id' => $account['coordinator']->id,
            'status' => 'pending',
        ]);

        $tempPassword = CompanyAccountService::staffResetCoordinatorAccess(
            $account['coordinator'],
            $staff,
            'Verified via corporate phone callback.',
            resetMfa: true
        );
        $this->assertNotEmpty($tempPassword);
        $this->assertFalse($account['coordinator']->fresh()->hasMfaEnabled());
        $this->assertDatabaseHas('company_recovery_requests', [
            'company_coordinator_id' => $account['coordinator']->id,
            'status' => 'verified_and_reset',
        ]);
    }

    public function test_scenarios_25_and_26_existing_individual_booking_and_staff_admin_compatibility(): void
    {
        // 25. Individual self-sponsored registration still works unchanged
        $session = $this->createPublishedSession(capacity: 15, feeCents: 0);
        $registration = BookingService::book([
            'session_id' => $session->id,
            'sponsorship' => 'self',
            'participants' => [[
                'full_name' => 'Individual Learner',
                'email' => 'individual@example.test',
                'phone' => '0129998888',
            ]],
            'terms_accepted' => true,
        ]);

        $this->assertSame(RegistrationStatus::Confirmed, $registration->status);

        // 26. Staff administration remains operational & attendance remains retired (404)
        $staff = $this->createStaffAdmin();
        $this->actingAs($staff)->get('/admin/companies')->assertOk();
        $this->actingAs($staff)->get('/admin/certificates')->assertOk();
        $this->actingAs($staff)->get('/admin/completions')->assertOk();
        $this->actingAs($staff)->get('/admin/attendance')->assertNotFound();
    }
}
