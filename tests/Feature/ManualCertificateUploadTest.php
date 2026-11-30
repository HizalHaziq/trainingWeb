<?php

namespace Tests\Feature;

use App\Enums\CertificateSourceType;
use App\Enums\SessionStatus;
use App\Enums\StaffRole;
use App\Enums\TrainingStatus;
use App\Exceptions\BookingException;
use App\Models\Certificate;
use App\Models\Company;
use App\Models\CompanyCoordinator;
use App\Models\RegistrationParticipant;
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
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ManualCertificateUploadTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Company::flushSchemaCache();
        CompanyCoordinator::flushSchemaCache();
        Certificate::flushSchemaCache();

        if (Role::count() === 0) {
            $this->seed(RolePermissionSeeder::class);
        }

        config(['training.malware_scanner_binary' => '/test-fixtures/certificate-scanner']);
        Process::fake(['*certificate-scanner*' => Process::result(exitCode: 0)]);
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

    private function createMinimalValidPdf(string $filename = 'manual-cert.pdf'): UploadedFile
    {
        $stream = "BT /F1 18 Tf 72 720 Td (MIROS Official Manual Certificate) Tj ET\n";
        $len = strlen($stream);
        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            4 => "<< /Length {$len} >>\nstream\n{$stream}endstream",
            5 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];
        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $num => $body) {
            $offsets[$num] = strlen($pdf);
            $pdf .= "{$num} 0 obj\n{$body}\nendobj\n";
        }
        $xref = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 {$count}\n0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";

        $tmpPath = tempnam(sys_get_temp_dir(), 'miros_cert_').'.pdf';
        file_put_contents($tmpPath, $pdf);

        return new UploadedFile($tmpPath, $filename, 'application/pdf', UPLOAD_ERR_OK, true);
    }

    /**
     * @return array{staff: User, company: Company, coordinator: CompanyCoordinator, user: User, regPart: RegistrationParticipant}
     */
    private function createEligibleCorporateParticipant(bool $approveCompletion = true): array
    {
        $staff = $this->createStaffAdmin();
        $regAccount = CompanyAccountService::registerCompanyAccount([
            'company_name' => 'CertTest Logistics Sdn Bhd',
            'registration_number' => '202601066778',
            'company_email' => 'hr@certtest.test',
            'company_phone' => '+60 3-5555 9999',
            'representative_name' => 'Cert Coordinator',
            'representative_position' => 'Manager',
            'login_email' => 'coord@certtest.test',
            'password' => 'StrongPass!2026#',
        ]);
        $coordinator = CompanyAccountService::approveCoordinator($regAccount['coordinator'], $staff, 'ssm_certificate');
        $employee = CompanyEmployeeService::addEmployee($coordinator->company, [
            'full_name' => 'Aiman Hakim',
            'email' => 'aiman@certtest.test',
            'id_number' => '910101105511',
        ], $coordinator->user);

        $category = TrainingCategory::factory()->create();
        $venue = Venue::factory()->create();
        $training = Training::factory()->create([
            'training_category_id' => $category->id,
            'status' => TrainingStatus::Published,
            'published_at' => now()->subDay(),
            'fee_cents' => 0,
            'has_assessment' => false,
        ]);
        $session = TrainingSession::factory()->create([
            'training_id' => $training->id,
            'venue_id' => $venue->id,
            'status' => SessionStatus::Open,
            'capacity' => 20,
            'fee_cents' => 0,
            'starts_at' => now()->addDays(10),
            'ends_at' => now()->addDays(11),
            'registration_deadline' => now()->addDays(5),
            'evaluation_required' => false,
        ]);

        $registration = CompanyPortalBookingService::registerEmployees($coordinator, $session, [$employee->id], termsAccepted: true);
        $coordinator->update(['booking_permissions' => ['self_approve' => true]]);
        BookingService::approve($registration, $coordinator->user, 'Approved.', companyApprover: $coordinator);

        $session->update([
            'registration_deadline' => now()->subDays(5),
            'starts_at' => now()->subDays(4),
            'ends_at' => now()->subDays(2),
            'status' => SessionStatus::Completed,
        ]);

        $regPart = $registration->registrationParticipants()->firstOrFail();

        if ($approveCompletion) {
            CertificateEligibilityService::approveCompletion($regPart, $staff, 'Completed all training modules.');
        }

        return [
            'staff' => $staff,
            'company' => $coordinator->company,
            'coordinator' => $coordinator,
            'user' => $coordinator->user,
            'regPart' => $regPart->fresh(),
        ];
    }

    public function test_scenario_11_system_generated_certificate_records_source_metadata_and_private_storage(): void
    {
        Storage::fake('local');
        $ctx = $this->createEligibleCorporateParticipant(approveCompletion: true);

        $cert = CertificateEligibilityService::issueCertificate($ctx['regPart'], $ctx['staff']);

        $this->assertSame(CertificateSourceType::SystemGenerated, $cert->resolvedSourceType());
        $this->assertStringStartsWith('certificates/', $cert->file_path);
        $this->assertTrue(Storage::disk('local')->exists($cert->file_path));
        $this->assertNotNull($cert->file_sha256);
        $this->assertGreaterThan(500, $cert->file_size_bytes);
        $this->assertDatabaseHas('audit_logs', ['event' => 'certificate.issued', 'subject_id' => $cert->id]);
    }

    public function test_scenario_12_manual_certificate_upload_stores_privately_audits_and_is_downloadable_by_company(): void
    {
        Storage::fake('local');
        $ctx = $this->createEligibleCorporateParticipant(approveCompletion: true);
        $pdf = $this->createMinimalValidPdf('miros-signed-aiman.pdf');

        // Fails securely when mandatory malware scanner binary is unconfigured
        config(['training.malware_scanner_binary' => '']);
        try {
            CertificateEligibilityService::issueManualCertificate($ctx['regPart'], $ctx['staff'], $pdf);
            $this->fail('Manual upload must fail securely when malware scanner is unconfigured.');
        } catch (BookingException $exception) {
            $this->assertStringContainsString('scanner', strtolower($exception->getMessage()));
        }

        config(['training.malware_scanner_binary' => '/test-fixtures/certificate-scanner']);
        $cert = CertificateEligibilityService::issueManualCertificate(
            regPart: $ctx['regPart'],
            actor: $ctx['staff'],
            uploadedPdf: $pdf,
            options: [
                'issued_at' => '2026-11-20',
                'manual_notes' => 'Signed physical copy scanned by MIROS secretariat.',
            ]
        );

        $this->assertSame(CertificateSourceType::ManualUpload, $cert->resolvedSourceType());
        $this->assertSame('clean', $cert->malware_scan_status);
        $this->assertSame($ctx['staff']->id, $cert->uploaded_by);
        $this->assertSame($ctx['staff']->id, $cert->approved_by);
        $this->assertSame('miros-signed-aiman.pdf', $cert->original_filename);
        $this->assertStringStartsWith('certificates/manual/', $cert->file_path);
        $this->assertTrue(Storage::disk('local')->exists($cert->file_path));
        $this->assertFalse(file_exists(public_path($cert->file_path)));
        $this->assertDatabaseHas('audit_logs', ['event' => 'certificate.manual_uploaded', 'subject_id' => $cert->id]);

        $this->actingAs($ctx['user'], 'company')
            ->get(route('company.certificates.index'))
            ->assertOk()
            ->assertSee($cert->number)
            ->assertSee('Manual Upload');

        $this->actingAs($ctx['user'], 'company')
            ->get(route('company.certificates.download', $cert))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_scenario_23_invalid_and_malicious_pdf_uploads_are_rejected(): void
    {
        Storage::fake('local');
        $ctx = $this->createEligibleCorporateParticipant(approveCompletion: true);

        $fakePdf = UploadedFile::fake()->createWithContent('evil.pdf', '<?php echo "pwned"; ?>');
        try {
            CertificateEligibilityService::issueManualCertificate($ctx['regPart'], $ctx['staff'], $fakePdf);
            $this->fail('Expected BookingException for non-PDF file.');
        } catch (BookingException $exception) {
            $this->assertStringContainsString('PDF', $exception->getMessage());
        }

        $jsPdf = UploadedFile::fake()->createWithContent(
            'js.pdf',
            "%PDF-1.4\n1 0 obj << /Type /Catalog /OpenAction << /S /JavaScript /JS (app.alert(1)) >> >> endobj\n%%EOF\n"
        );
        try {
            CertificateEligibilityService::issueManualCertificate($ctx['regPart'], $ctx['staff'], $jsPdf);
            $this->fail('Expected BookingException for JavaScript PDF.');
        } catch (BookingException $exception) {
            $this->assertStringContainsString('PDF', $exception->getMessage());
        }

        $this->assertSame(0, Certificate::where('registration_participant_id', $ctx['regPart']->id)->count());
    }

    public function test_scenario_27_manual_upload_enforces_eligibility_and_blocks_overwriting_existing_certificates(): void
    {
        Storage::fake('local');

        $ineligibleCtx = $this->createEligibleCorporateParticipant(approveCompletion: false);
        $pdf1 = $this->createMinimalValidPdf('ineligible.pdf');

        try {
            CertificateEligibilityService::issueManualCertificate($ineligibleCtx['regPart'], $ineligibleCtx['staff'], $pdf1);
            $this->fail('Manual upload must NOT bypass completion eligibility rules.');
        } catch (BookingException $exception) {
            $this->assertStringContainsString('not eligible', strtolower($exception->getMessage()));
        }

        CertificateEligibilityService::approveCompletion($ineligibleCtx['regPart'], $ineligibleCtx['staff']);
        $firstCert = CertificateEligibilityService::issueManualCertificate($ineligibleCtx['regPart'], $ineligibleCtx['staff'], $pdf1);
        $originalHash = $firstCert->file_sha256;

        $pdf2 = $this->createMinimalValidPdf('overwrite-attempt.pdf');
        try {
            CertificateEligibilityService::issueManualCertificate($ineligibleCtx['regPart'], $ineligibleCtx['staff'], $pdf2);
            $this->fail('Second manual upload must not overwrite existing certificate.');
        } catch (BookingException $exception) {
            $this->assertStringContainsString('already exists', strtolower($exception->getMessage()));
        }

        $this->assertSame($originalHash, hash_file('sha256', Storage::disk('local')->path($firstCert->file_path)));
    }
}
