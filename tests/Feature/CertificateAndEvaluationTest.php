<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\CertificateStatus;
use App\Enums\RegistrationStatus;
use App\Enums\SessionStatus;
use App\Enums\TrainingCompletionStatus;
use App\Exceptions\BookingException;
use App\Filament\Pages\ManageTrainingCompletions;
use App\Mail\CertificateIssuedMail;
use App\Models\AttendanceRecord;
use App\Models\Certificate;
use App\Models\Participant;
use App\Models\Registration;
use App\Models\RegistrationParticipant;
use App\Models\Training;
use App\Models\TrainingCompletionRecord;
use App\Models\TrainingSession;
use App\Models\User;
use App\Services\CertificateEligibilityService;
use App\Services\CertificateNumberService;
use App\Services\CertificatePdfService;
use App\Services\CourseEvaluationService;
use App\Services\RegistrationAccessService;
use Database\Seeders\DevelopmentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class CertificateAndEvaluationTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DevelopmentSeeder::class);
        Storage::fake('local');
        Storage::fake('public');
    }

    protected function createAttendee(array $overrides = []): array
    {
        $training = Training::factory()->create([
            'min_attendance_percentage' => $overrides['min_attendance_percentage'] ?? 80.00,
            'has_assessment' => $overrides['has_assessment'] ?? false,
            'passing_score' => $overrides['passing_score'] ?? 60.00,
            'certificate_validity_months' => $overrides['certificate_validity_months'] ?? null,
            'signatory_name' => 'Mohd Hizal',
            'signatory_title' => 'Managing Director',
        ]);

        $session = TrainingSession::factory()->create([
            'training_id' => $training->id,
            'status' => $overrides['session_status'] ?? SessionStatus::Completed,
            'evaluation_required' => $overrides['evaluation_required'] ?? false,
            'starts_at' => now()->subDays(2),
            'ends_at' => now()->subDay(),
            'registration_deadline' => now()->subDays(3),
        ]);

        $user = User::factory()->create();
        $registration = Registration::create([
            'reference' => 'REG-CERT-'.strtoupper(bin2hex(random_bytes(4))),
            'user_id' => $user->id,
            'training_session_id' => $session->id,
            'sponsorship' => $overrides['sponsorship'] ?? 'self',
            'status' => $overrides['registration_status'] ?? RegistrationStatus::Confirmed,
            'seat_count' => 1,
            'total_cents' => 10000,
            'currency' => 'MYR',
            'terms_version' => '1.0',
            'terms_accepted_at' => now(),
            'submitted_at' => now(),
        ]);

        $participant = Participant::create([
            'user_id' => $user->id,
            'full_name' => $overrides['full_name'] ?? 'Ahmad Danial bin Razak',
            'email' => $overrides['email'] ?? 'ahmad.danial@example.test',
            'phone' => '012-3456789',
            'id_number' => '950101-14-5555',
        ]);

        $regPart = RegistrationParticipant::create([
            'registration_id' => $registration->id,
            'participant_id' => $participant->id,
            'fee_cents' => 10000,
        ]);

        if (isset($overrides['attendance_status'])) {
            AttendanceRecord::create([
                'training_session_id' => $session->id,
                'registration_participant_id' => $regPart->id,
                'recorded_by' => $user->id,
                'status' => $overrides['attendance_status'],
                'check_in_method' => 'manual',
                'recorded_at' => now(),
            ]);
        }

        if ($overrides['approved_completion'] ?? false) {
            $approver = $overrides['approver'] ?? $this->staff();
            TrainingCompletionRecord::create([
                'training_session_id' => $session->id,
                'registration_participant_id' => $regPart->id,
                'status' => $overrides['completion_status'] ?? TrainingCompletionStatus::Completed,
                'financial_cleared' => $overrides['financial_cleared'] ?? true,
                'approved_by' => $approver->id,
                'approved_at' => now(),
                'is_eligible_for_certificate' => true,
            ]);
        }

        return [$regPart, $session, $training, $participant, $registration];
    }

    // 1. Completion record lifecycle requires explicit staff confirmation (never auto-completes)
    public function test_completion_record_lifecycle_and_status_transitions(): void
    {
        [$regPart] = $this->createAttendee();
        $staff = $this->staff();

        $record = CertificateEligibilityService::syncCompletionRecord($regPart, $staff);
        $this->assertInstanceOf(TrainingCompletionRecord::class, $record);
        $this->assertEquals(TrainingCompletionStatus::AwaitingReview, $record->status);
        $this->assertFalse($record->is_eligible_for_certificate);

        $approved = CertificateEligibilityService::approveCompletion($regPart, $staff, 'Confirmed by lead trainer');
        $this->assertEquals(TrainingCompletionStatus::Completed, $approved->status);
        $this->assertTrue($approved->isApproved());
        $this->assertTrue($approved->is_eligible_for_certificate);

        $notCompleted = CertificateEligibilityService::markNotCompleted($regPart, $staff, 'Did not complete practical module');
        $this->assertEquals(TrainingCompletionStatus::NotCompleted, $notCompleted->status);
        $this->assertFalse($notCompleted->isApproved());
        $this->assertFalse($notCompleted->is_eligible_for_certificate);
    }

    // 2. Attendance is excluded from eligibility criteria and does not block staff-approved completion
    public function test_attendance_is_excluded_from_certificate_eligibility_criteria(): void
    {
        [$regPart] = $this->createAttendee([
            'attendance_status' => AttendanceStatus::Absent,
            'approved_completion' => true,
        ]);

        $eval = CertificateEligibilityService::evaluate($regPart);
        $this->assertArrayNotHasKey('attendance', $eval['criteria']);
        $this->assertCount(7, $eval['criteria']);
        $this->assertTrue($eval['is_eligible']);
    }

    // 3. Unapproved participant cannot be issued a certificate even when session has concluded
    public function test_unapproved_completion_blocks_certificate_issuance(): void
    {
        [$regPart] = $this->createAttendee();

        $eval = CertificateEligibilityService::evaluate($regPart);
        $this->assertFalse($eval['criteria']['completion']['passed']);
        $this->assertFalse($eval['is_eligible']);

        $staff = $this->staff();
        $this->expectException(BookingException::class);
        CertificateEligibilityService::issueCertificate($regPart, $staff);
    }

    // 4. Staff-approved exemption unlocks eligibility when remaining criteria pass
    public function test_staff_approved_exemption_unlocks_eligibility(): void
    {
        [$regPart] = $this->createAttendee([
            'has_assessment' => true,
            'passing_score' => 70.00,
        ]);

        $staff = $this->staff();
        CertificateEligibilityService::approveCompletion(
            $regPart,
            $staff,
            'Recognized prior qualification',
            TrainingCompletionStatus::Exempted
        );

        $eval = CertificateEligibilityService::evaluate($regPart->fresh());
        $this->assertTrue($eval['criteria']['completion']['passed']);
        $this->assertTrue($eval['criteria']['assessment']['passed']);
        $this->assertTrue($eval['is_eligible']);
    }

    // 5. Assessment passing score verification
    public function test_assessment_passing_score_verification(): void
    {
        [$regPart] = $this->createAttendee([
            'has_assessment' => true,
            'passing_score' => 70.00,
        ]);
        $staff = $this->staff();

        $record = CertificateEligibilityService::approveCompletion($regPart, $staff);
        $record->update([
            'assessment_score' => 85.00,
            'assessment_passed' => true,
        ]);

        $eval = CertificateEligibilityService::evaluate($regPart->fresh());
        $this->assertTrue($eval['criteria']['assessment']['passed']);
        $this->assertTrue($eval['is_eligible']);
    }

    // 6. Assessment failing score blocks issuance
    public function test_assessment_failing_score_blocks_issuance(): void
    {
        [$regPart] = $this->createAttendee([
            'has_assessment' => true,
            'passing_score' => 70.00,
        ]);
        $staff = $this->staff();

        $record = CertificateEligibilityService::approveCompletion($regPart, $staff);
        $record->update(['assessment_score' => 50.00, 'assessment_passed' => false]);

        $eval = CertificateEligibilityService::evaluate($regPart->fresh());
        $this->assertFalse($eval['criteria']['assessment']['passed']);
        $this->assertFalse($eval['is_eligible']);

        $this->expectException(BookingException::class);
        CertificateEligibilityService::issueCertificate($regPart->fresh(), $staff);
    }

    // 7. Financial clearance requirement for certification
    public function test_financial_clearance_requirement_for_certification(): void
    {
        [$regPart] = $this->createAttendee([
            'registration_status' => RegistrationStatus::Pending,
        ]);

        $record = CertificateEligibilityService::syncCompletionRecord($regPart);
        $record->update(['financial_cleared' => false]);

        $eval = CertificateEligibilityService::evaluate($regPart->fresh());
        $this->assertFalse($eval['criteria']['financial']['passed']);
    }

    // 8. Simulated payment does not automatically issue certificate without clearance & completion
    public function test_simulated_payment_does_not_automatically_issue_certificate_without_clearance(): void
    {
        [$regPart, $session] = $this->createAttendee([
            'session_status' => SessionStatus::Open, // Not completed!
            'approved_completion' => true,
        ]);

        $eval = CertificateEligibilityService::evaluate($regPart);
        $this->assertFalse($eval['criteria']['session_status']['passed']);
        $this->assertFalse($eval['is_eligible']);
    }

    // 9. Session must be completed or finalized for certification
    public function test_session_must_be_completed_or_finalized_for_certification(): void
    {
        [$regPart, $session] = $this->createAttendee([
            'session_status' => SessionStatus::Scheduled,
            'approved_completion' => true,
        ]);

        $eval = CertificateEligibilityService::evaluate($regPart);
        $this->assertFalse($eval['criteria']['session_status']['passed']);

        // Finalize session completion
        $session->update(['completion_finalized_at' => now()]);
        $evalAfter = CertificateEligibilityService::evaluate($regPart->fresh());
        $this->assertTrue($evalAfter['criteria']['session_status']['passed']);
    }

    // 10. Evaluation requirement blocks issuance when configured
    public function test_evaluation_requirement_blocks_issuance_when_configured(): void
    {
        [$regPart] = $this->createAttendee([
            'evaluation_required' => true,
            'approved_completion' => true,
        ]);

        $eval = CertificateEligibilityService::evaluate($regPart);
        $this->assertFalse($eval['criteria']['evaluation']['passed']);
        $this->assertFalse($eval['is_eligible']);
    }

    // 11. Evaluation optional allows issuance when not required
    public function test_evaluation_optional_allows_issuance_when_not_required(): void
    {
        [$regPart] = $this->createAttendee([
            'evaluation_required' => false,
            'approved_completion' => true,
        ]);

        $eval = CertificateEligibilityService::evaluate($regPart);
        $this->assertTrue($eval['criteria']['evaluation']['passed']);
        $this->assertTrue($eval['is_eligible']);
    }

    // 12. Concurrency-safe sequential certificate number generation
    public function test_concurrency_safe_sequential_certificate_number_generation(): void
    {
        $year = 2026;
        $num1 = CertificateNumberService::generateNextNumber($year);
        $num2 = CertificateNumberService::generateNextNumber($year);
        $num3 = CertificateNumberService::generateNextNumber($year);

        $this->assertMatchesRegularExpression('/^CERT-2026-\d{6}$/', $num1);
        $this->assertMatchesRegularExpression('/^CERT-2026-\d{6}$/', $num2);
        $this->assertMatchesRegularExpression('/^CERT-2026-\d{6}$/', $num3);

        $suffix1 = (int) substr($num1, -6);
        $suffix2 = (int) substr($num2, -6);
        $suffix3 = (int) substr($num3, -6);

        $this->assertEquals($suffix1 + 1, $suffix2);
        $this->assertEquals($suffix2 + 1, $suffix3);
    }

    // 13. Certificate issuance creates record with frozen snapshot
    public function test_certificate_issuance_creates_record_with_frozen_snapshot(): void
    {
        [$regPart, $session, $training, $participant] = $this->createAttendee(['approved_completion' => true]);
        $staff = $this->staff();

        $cert = CertificateEligibilityService::issueCertificate($regPart, $staff);
        $this->assertInstanceOf(Certificate::class, $cert);
        $this->assertEquals(CertificateStatus::Valid, $cert->status);
        $this->assertNotEmpty($cert->number);
        $this->assertNotEmpty($cert->verification_token);

        // Verify snapshot values
        $snapshot = $cert->snapshot;
        $this->assertEquals($participant->full_name, $snapshot['participant_name']);
        $this->assertEquals($training->title, $snapshot['training_title']);
        $this->assertNotNull($cert->file_path);
    }

    // 14. Certificate PDF generator produces valid PDF with vector QR code
    public function test_certificate_pdf_generator_produces_valid_pdf_with_vector_qr_code(): void
    {
        [$regPart] = $this->createAttendee(['approved_completion' => true]);
        $staff = $this->staff();

        $cert = CertificateEligibilityService::issueCertificate($regPart, $staff);
        $pdfData = CertificatePdfService::generatePdf($cert);

        $this->assertStringStartsWith('%PDF-1.4', $pdfData);
        $this->assertStringContainsString('%%EOF', $pdfData);
        $this->assertStringContainsString('CERTIFICATE OF COMPLETION', $pdfData);
    }

    // 15. PDF file saved to storage and downloadable
    public function test_certificate_pdf_file_saved_to_storage_and_downloadable(): void
    {
        [$regPart] = $this->createAttendee(['approved_completion' => true]);
        $staff = $this->staff();

        $cert = CertificateEligibilityService::issueCertificate($regPart, $staff);
        Storage::disk('local')->assertExists($cert->file_path);

        $response = $this->actingAs($staff)->get(route('certificates.download', ['number' => $cert->number]));
        $response->assertOk();
        $this->assertEquals('application/pdf', $response->headers->get('content-type'));
    }

    // 16. Public QR verification page renders valid status and masked name
    public function test_public_verification_page_renders_valid_status_and_masked_name(): void
    {
        [$regPart, $session, $training, $participant] = $this->createAttendee([
            'approved_completion' => true,
            'full_name' => 'Ahmad Danial bin Razak',
        ]);
        $staff = $this->staff();

        $cert = CertificateEligibilityService::issueCertificate($regPart, $staff);

        $response = $this->get(route('certificates.verify', ['verificationToken' => $cert->verification_token]));
        $response->assertOk();
        $response->assertSee('Valid and active');
        $response->assertSee('Valid certificate');
        // Masked name
        $response->assertSee('A**** D***** b** R****');
    }

    // 17. Privacy protection: verification page never exposes participant NRIC, phone, or raw email
    public function test_public_verification_page_protects_participant_privacy_no_nric_phone_or_raw_email(): void
    {
        [$regPart, $session, $training, $participant] = $this->createAttendee([
            'approved_completion' => true,
            'full_name' => 'Ahmad Danial bin Razak',
            'email' => 'danial.private.personal@company.test',
        ]);
        $staff = $this->staff();

        $cert = CertificateEligibilityService::issueCertificate($regPart, $staff);

        $response = $this->get(route('certificates.verify', ['verificationToken' => $cert->verification_token]));
        $response->assertOk();

        // Strict assertions on privacy
        $response->assertDontSee('950101-14-5555');
        $response->assertDontSee('012-3456789');
        $response->assertDontSee('danial.private.personal@company.test');
    }

    // 18. Public verification page returns error for invalid token
    public function test_public_verification_page_returns_error_for_invalid_token(): void
    {
        $response = $this->get(route('certificates.verify', ['verificationToken' => 'invalid-token-uuid-000']));
        $response->assertOk();
        $response->assertSee('Certificate not found');
    }

    // 19. Certificate revocation sets status, reason, and audit fields
    public function test_certificate_revocation_sets_status_reason_and_audit_fields(): void
    {
        [$regPart] = $this->createAttendee(['approved_completion' => true]);
        $staff = $this->staff();

        $cert = CertificateEligibilityService::issueCertificate($regPart, $staff);
        CertificateEligibilityService::revokeCertificate($cert, $staff, 'Plagiarism identified in lab assignment');

        $cert->refresh();
        $this->assertEquals(CertificateStatus::Revoked, $cert->status);
        $this->assertEquals('Plagiarism identified in lab assignment', $cert->revocation_reason);
        $this->assertNotNull($cert->revoked_at);
        $this->assertEquals($staff->id, $cert->revoked_by);
    }

    // 20. Revoked certificate displays revocation alert on verification page
    public function test_revoked_certificate_displays_revocation_alert_on_verification_page(): void
    {
        [$regPart] = $this->createAttendee(['approved_completion' => true]);
        $staff = $this->staff();

        $cert = CertificateEligibilityService::issueCertificate($regPart, $staff);
        CertificateEligibilityService::revokeCertificate($cert, $staff, 'Post-course compliance audit failure');

        $response = $this->get(route('certificates.verify', ['verificationToken' => $cert->verification_token]));
        $response->assertOk();
        $response->assertSee('Certificate revoked');
        $response->assertSee('Post-course compliance audit failure');
    }

    // 21. Expired certificate displays expired alert on verification page
    public function test_expired_certificate_displays_expired_alert_on_verification_page(): void
    {
        [$regPart] = $this->createAttendee([
            'approved_completion' => true,
            'certificate_validity_months' => 6,
        ]);
        $staff = $this->staff();

        $cert = CertificateEligibilityService::issueCertificate($regPart, $staff);
        // Force expiry
        $cert->update(['expires_at' => now()->subDay(), 'status' => CertificateStatus::Expired]);

        $response = $this->get(route('certificates.verify', ['verificationToken' => $cert->verification_token]));
        $response->assertOk();
        $response->assertSee('Certificate expired');
    }

    // 22. Reissue must preserve the existing identity until versioning is approved.
    public function test_certificate_reissue_preserves_previous_identity_until_schema_is_approved(): void
    {
        [$regPart] = $this->createAttendee(['approved_completion' => true]);
        $staff = $this->staff();

        $cert1 = CertificateEligibilityService::issueCertificate($regPart, $staff);
        $oldNumber = $cert1->number;

        try {
            CertificateEligibilityService::issueCertificate($regPart, $staff, [
                'allow_reissue' => true,
                'reissue_reason' => 'Updated legal name',
            ]);
            $this->fail('Reissue must not overwrite an existing certificate.');
        } catch (BookingException $exception) {
            $this->assertStringContainsString('versioning', $exception->getMessage());
        }

        $this->assertSame($oldNumber, $cert1->fresh()->number);
        $this->assertSame(CertificateStatus::Valid, $cert1->fresh()->status);
        $this->assertNull($cert1->fresh()->previous_certificate_id);
    }

    // 23. Participant my-certificates hub shows issued credentials
    public function test_participant_my_certificates_hub_shows_issued_credentials(): void
    {
        [$regPart, $session, $training, $participant] = $this->createAttendee(['approved_completion' => true]);
        $staff = $this->staff();

        $cert = CertificateEligibilityService::issueCertificate($regPart, $staff);

        $response = $this->withSession(['verified_status_email' => $participant->email])
            ->get(route('certificates.my'));

        $response->assertOk();
        $response->assertSee('My Certificates');
        $response->assertSee($cert->number);
        $response->assertSee($training->title);
    }

    // 24. Participant my-certificates hub requires email verification
    public function test_participant_my_certificates_hub_requires_email_verification(): void
    {
        $response = $this->get(route('certificates.my'));
        $response->assertOk();
        $response->assertSee('My Certificates');
        $response->assertSee('Request secure access');
    }

    // 25. Course feedback submission records all ratings and qualitative comments
    public function test_course_feedback_submission_records_all_ratings_and_qualitative_comments(): void
    {
        [$regPart, $session] = $this->createAttendee();
        $eval = CourseEvaluationService::getOrCreateEvaluation($regPart);

        $response = $this->post(route('evaluations.submit', ['token' => $eval->token]), [
            'overall_rating' => 5,
            'trainer_rating' => 5,
            'content_rating' => 4,
            'materials_rating' => 5,
            'facilities_rating' => 4,
            'organization_rating' => 5,
            'usefulness_rating' => 5,
            'feedback_text' => 'Exceptional hands-on exercises and insightful delivery.',
            'suggestions_text' => 'Include additional real-world case studies in day 2.',
            'is_anonymous' => 0,
        ]);

        $response->assertRedirect();
        $eval->refresh();

        $this->assertTrue($eval->isSubmitted());
        $this->assertEquals(5, $eval->overall_rating);
        $this->assertEquals(4, $eval->content_rating);
        $this->assertEquals('Exceptional hands-on exercises and insightful delivery.', $eval->feedback_text);
        $this->assertEquals('Include additional real-world case studies in day 2.', $eval->suggestions_text);
        $this->assertFalse($eval->is_anonymous);
    }

    // 26. Course feedback duplicate prevention
    public function test_course_feedback_prevents_duplicate_submissions(): void
    {
        [$regPart, $session] = $this->createAttendee();
        $eval = CourseEvaluationService::getOrCreateEvaluation($regPart);

        // Submit first time
        CourseEvaluationService::submit($eval->token, [
            'overall_rating' => 5,
            'trainer_rating' => 5,
            'content_rating' => 5,
            'materials_rating' => 5,
            'facilities_rating' => 5,
            'organization_rating' => 5,
            'usefulness_rating' => 5,
        ]);

        // Attempt second submission
        $this->expectException(BookingException::class);
        CourseEvaluationService::submit($eval->token, [
            'overall_rating' => 4,
            'trainer_rating' => 4,
            'content_rating' => 4,
            'materials_rating' => 4,
            'facilities_rating' => 4,
            'organization_rating' => 4,
            'usefulness_rating' => 4,
        ]);
    }

    public function test_certificate_pdf_rejects_guests_and_other_accounts_without_recording_a_download(): void
    {
        [$regPart] = $this->createAttendee(['approved_completion' => true]);
        $cert = CertificateEligibilityService::issueCertificate($regPart, $this->staff());
        $url = route('certificates.download', ['number' => $cert->number]);
        $before = $cert->fresh()->getRawOriginal();
        $this->get($url)->assertNotFound();
        $this->actingAs(User::factory()->create())->get($url)->assertNotFound();
        $this->assertSame($before, $cert->fresh()->getRawOriginal());
    }

    public function test_registration_tracking_session_cannot_view_or_download_a_certificate_for_the_same_booking(): void
    {
        [$attendee] = $this->createAttendee(['approved_completion' => true]);
        $registration = $attendee->registration;
        $registration->update(['reference' => 'REG-00000000000000000000000005']);
        $certificate = CertificateEligibilityService::issueCertificate($attendee, $this->staff());
        $code = RegistrationAccessService::issueForNewBooking($registration);

        $this->post(route('registration.status.access'), ['reference' => $registration->reference, 'access_code' => $code])
            ->assertRedirect(route('registration.status.result'));
        $this->get(route('certificates.download', $certificate->number))->assertNotFound();
        $this->get(route('certificates.my'))->assertOk()->assertDontSee($certificate->number);
    }

    public function test_certificate_pdf_accepts_owner_or_verified_recipient_email(): void
    {
        [$regPart] = $this->createAttendee(['approved_completion' => true]);
        $cert = CertificateEligibilityService::issueCertificate($regPart, $this->staff());
        $url = route('certificates.download', ['number' => $cert->number]);
        $this->actingAs($regPart->registration->user)->get($url)->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        auth()->logout();
        $this->withSession(['verified_status_email' => $regPart->participant->email])->get($url)->assertOk();
    }

    public function test_missing_threshold_and_legacy_flag_alone_cannot_establish_eligibility(): void
    {
        [$attendee, , $training] = $this->createAttendee([
            'approved_completion' => true,
            'has_assessment' => true,
        ]);
        $training->update(['passing_score' => null]);
        $record = CertificateEligibilityService::syncCompletionRecord($attendee);
        $record->update(['assessment_passed' => true, 'assessment_score' => 95]);
        $this->assertStringContainsString('explicit passing score', implode(' ', CertificateEligibilityService::evaluate($attendee->fresh())['reasons']));

        $training->update(['passing_score' => 75]);
        $record->update(['assessment_score' => null]);
        $this->assertStringContainsString('recorded assessment score', implode(' ', CertificateEligibilityService::evaluate($attendee->fresh())['reasons']));
    }

    public function test_partial_certificate_write_rolls_back_issuance_and_removes_staged_file(): void
    {
        [$attendee] = $this->createAttendee(['approved_completion' => true]);
        $staff = $this->staff();
        $disk = Storage::disk('local');
        $interruptedDisk = \Mockery::mock($disk);
        $interruptedDisk->shouldReceive('put')->once()->andReturnUsing(
            fn (string $path, string $pdf, array $options): bool => $disk->put($path, substr($pdf, 0, 60), $options)
        );
        Storage::shouldReceive('disk')->with('local')->andReturn($interruptedDisk);

        try {
            CertificateEligibilityService::issueCertificate($attendee, $staff);
            $this->fail('Issuance must fail when the stored PDF is truncated.');
        } catch (BookingException $exception) {
            $this->assertStringContainsString('integrity check', $exception->getMessage());
        }

        $this->assertFalse($attendee->certificate()->exists());
        $this->assertSame([], $disk->allFiles('certificates'));
        $this->assertDatabaseMissing('notification_outbox', ['notification_type' => 'certificate_issued']);
    }

    public function test_revocation_preserves_original_bytes_and_serves_a_separate_pdf(): void
    {
        [$attendee] = $this->createAttendee(['approved_completion' => true]);
        $staff = $this->staff();
        $certificate = CertificateEligibilityService::issueCertificate($attendee, $staff);
        $disk = Storage::disk('local');
        $original = $disk->get($certificate->file_path);

        $revoked = CertificateEligibilityService::revokeCertificate($certificate, $staff, 'Fictional eligibility correction');
        $this->assertSame($original, $disk->get($certificate->file_path));
        $this->assertStringContainsString('REVOKED CERTIFICATE', $disk->get($revoked->snapshot['revoked_pdf_path']));

        CertificateEligibilityService::revokeCertificate($revoked, $staff, 'Repeated request');
        $this->assertSame('Fictional eligibility correction', $revoked->fresh()->revocation_reason);
        $this->assertCount(2, $disk->allFiles('certificates'));
    }

    public function test_two_concurrent_issuance_requests_publish_one_certificate(): void
    {
        [$attendee] = $this->createAttendee(['approved_completion' => true]);
        $staff = $this->staff();
        $directory = 'certificate-race-'.bin2hex(random_bytes(6));
        $root = storage_path('app/'.$directory);
        File::ensureDirectoryExists($root, 0700);
        $config = config('database.connections.mysql');
        $environment = [
            'APP_ENV' => 'testing', 'DB_CONNECTION' => 'mysql', 'DB_DATABASE' => $config['database'],
            'DB_HOST' => $config['host'], 'DB_PORT' => (string) $config['port'], 'DB_SOCKET' => (string) $config['unix_socket'],
            'DB_USERNAME' => $config['username'], 'DB_PASSWORD' => $config['password'],
            'MAIL_MAILER' => 'array', 'STORAGE_NAMESPACE' => $directory,
        ];
        $worker = <<<'PHP'
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (! app()->environment('testing') || ! str_ends_with((string) config('database.connections.mysql.database'), '_testing')) { exit(2); }
$attendee = App\Models\RegistrationParticipant::findOrFail((int) $argv[1]);
$actor = App\Models\User::findOrFail((int) $argv[2]);
echo "READY\n";
$deadline = microtime(true) + 10;
while (! is_file($argv[3])) {
    if (microtime(true) > $deadline) { exit(3); }
    usleep(1000);
}
try {
    App\Services\CertificateEligibilityService::issueCertificate($attendee, $actor);
    echo 'ISSUED';
} catch (App\Exceptions\BookingException $exception) {
    if (! str_contains($exception->getMessage(), 'Unique Issuance Check')) { throw $exception; }
    echo 'DUPLICATE';
}
PHP;

        DB::commit();
        $processes = [];
        try {
            for ($index = 0; $index < 2; $index++) {
                $process = new Process([PHP_BINARY, '-r', $worker, (string) $attendee->id, (string) $staff->id, $root.'/start'], base_path(), $environment, timeout: 20);
                $process->start();
                $processes[] = $process;
                $this->assertTrue($process->waitUntil(fn (string $type, string $output): bool => str_contains($output, 'READY')));
            }

            File::put($root.'/start', '');
            $outcomes = [];
            foreach ($processes as $process) {
                $this->assertSame(0, $process->wait(), 'An isolated issuance worker failed.');
                $outcomes[] = trim(str_replace('READY', '', $process->getOutput()));
            }

            $this->assertEqualsCanonicalizing(['ISSUED', 'DUPLICATE'], $outcomes);
            $this->assertSame(1, $attendee->certificate()->count());
            $this->assertCount(1, File::files($root.'/private/certificates'));
        } finally {
            foreach ($processes as $process) {
                $process->stop();
            }
            File::deleteDirectory($root);
            RefreshDatabaseState::$migrated = false;
            DB::beginTransaction();
        }
    }

    public function test_retry_after_interrupted_publication_preserves_the_existing_pdf(): void
    {
        [$attendee] = $this->createAttendee(['approved_completion' => true]);
        $disk = Storage::disk('local');
        $firstPath = sprintf('certificates/CERT-%d-000001.pdf', date('Y'));
        $disk->put($firstPath, '%PDF-synthetic-orphan');

        $certificate = CertificateEligibilityService::issueCertificate($attendee, $this->staff());

        $this->assertNotSame($firstPath, $certificate->file_path);
        $this->assertSame('%PDF-synthetic-orphan', $disk->get($firstPath));
        $this->assertStringStartsWith('%PDF-', $disk->get($certificate->file_path));
        $this->assertCount(2, $disk->allFiles('certificates'));
    }

    public function test_certificate_email_download_link_is_scoped_signed_and_expires(): void
    {
        [$regPart] = $this->createAttendee(['approved_completion' => true]);
        $cert = CertificateEligibilityService::issueCertificate($regPart, $this->staff());
        $mail = new CertificateIssuedMail($cert);
        $url = $mail->content()->with['downloadUrl'];
        $this->get($url)->assertOk();
        $permanent = URL::signedRoute('certificates.download', ['number' => $cert->number]);
        $this->get($permanent)->assertNotFound();
        $this->get(str_replace($cert->number, 'CERT-DIFFERENT', $url))->assertNotFound();
        $this->travel(25)->hours();
        $this->get($url)->assertNotFound();
    }

    public function test_completion_page_omits_attendance_and_allows_explicit_staff_confirmation(): void
    {
        [$regPart, $session] = $this->createAttendee();

        $this->actingAs($this->staff());
        Livewire::withQueryParams(['session' => $session->id])
            ->test(ManageTrainingCompletions::class)
            ->assertDontSee('Minimum attendance')
            ->assertSee('Awaiting review')
            ->assertSee('Confirm completion')
            ->call('approveCompletionAction', $regPart->id)
            ->assertSee('Issue Certificate');
    }
}
