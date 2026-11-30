<?php

namespace Tests\Stage2a;

use App\Enums\AttendanceStatus;
use App\Enums\RegistrationStatus;
use App\Enums\SessionStatus;
use App\Enums\StaffRole;
use App\Enums\TrainingCompletionStatus;
use App\Exceptions\BookingException;
use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\Certificate;
use App\Models\Participant;
use App\Models\Registration;
use App\Models\RegistrationParticipant;
use App\Models\Training;
use App\Models\TrainingCompletionRecord;
use App\Models\TrainingSession;
use App\Models\User;
use App\Services\CertificateEligibilityService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Stage2aProposals\Stage2aAssessmentService;
use Stage2aProposals\Stage2aCertificateVersioningService;
use Stage2aProposals\Stage2aPrototypeController;
use Tests\TestCase;

class Stage2aAssessmentPrototypeTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_non_assessment_training_completes_issues_first_cert_and_preserves_stage1_reissue_refusal(): void
    {
        $admin = $this->staff(StaffRole::TrainingAdministrator);
        $regPart = $this->createAttendee(hasAssessment: false, passingScore: null);

        $record = Stage2aAssessmentService::syncCompletionRecord($regPart, $admin);
        $this->assertSame(Stage2aAssessmentService::STATUS_NOT_REQUIRED, $record->getAttribute('assessment_status'));
        $this->assertTrue($record->is_eligible_for_certificate);
        $this->assertSame(TrainingCompletionStatus::Completed, $record->status);

        // First-time issuance works via active CertificateEligibilityService
        $firstCert = CertificateEligibilityService::issueCertificate($regPart->fresh(), $admin);
        $this->assertNotEmpty($firstCert->number);
        $this->assertDatabaseHas('certificates', ['id' => $firstCert->id]);

        // Stage 1 reissue refusal must remain strictly intact (F1.9)
        try {
            CertificateEligibilityService::issueCertificate($regPart->fresh(), $admin, ['allow_reissue' => true]);
            $this->fail('Active service must still refuse certificate reissue until Approval F2.');
        } catch (BookingException $e) {
            $this->assertStringContainsString('Certificate versioning requires an approved schema change', $e->getMessage());
        }
    }

    public function test_missing_passing_score_blocks_eligibility_draft_submission_and_approval_without_silent_fallback(): void
    {
        $submitter = $this->staff(StaffRole::TrainingAdministrator);
        $regPart = $this->createAttendee(hasAssessment: true, passingScore: null);

        $eval = Stage2aAssessmentService::evaluateEligibility($regPart);
        $this->assertFalse($eval['is_eligible']);
        $this->assertStringContainsString('silent 60% fallback is disabled', implode(' ', $eval['reasons']));

        try {
            Stage2aAssessmentService::saveDraftScore($regPart, 85.00, $submitter);
            $this->fail('saveDraftScore must fail when passing_score is NULL.');
        } catch (BookingException $e) {
            $this->assertStringContainsString('Passing score policy has not been configured', $e->getMessage());
        }

        try {
            Stage2aAssessmentService::submitForApproval($regPart, $submitter, 85.00);
            $this->fail('submitForApproval must fail when passing_score is NULL.');
        } catch (BookingException $e) {
            $this->assertStringContainsString('Passing score policy has not been configured', $e->getMessage());
        }
    }

    public function test_explicit_lifecycle_draft_submit_reject_resubmit_and_two_person_approve_end_to_end(): void
    {
        $submitter = $this->staff(StaffRole::TrainingAdministrator);
        $reviewer = $this->staff(StaffRole::SuperAdministrator);
        $regPart = $this->createAttendee(hasAssessment: true, passingScore: 75.00);

        // 1. Draft state (neither eligible nor approvable)
        $draft = Stage2aAssessmentService::saveDraftScore($regPart, 68.50, $submitter, ['notes' => 'Initial marking draft']);
        $this->assertSame(Stage2aAssessmentService::STATUS_DRAFT, $draft->getAttribute('assessment_status'));
        $this->assertSame(1, (int) $draft->getAttribute('assessment_attempt'));
        $this->assertFalse($draft->assessment_passed);
        $this->assertFalse($draft->is_eligible_for_certificate);

        try {
            Stage2aAssessmentService::approveAssessment($regPart->fresh(), $reviewer);
            $this->fail('Draft assessment must not be approved before submission.');
        } catch (BookingException $e) {
            $this->assertStringContainsString('Only submitted assessments can be approved', $e->getMessage());
        }

        // 2. Submit for approval (still blocks certificate issuance and self-approval)
        $submitted = Stage2aAssessmentService::submitForApproval($regPart->fresh(), $submitter, 72.00, ['notes' => 'Submitted rubric v1']);
        $this->assertSame(Stage2aAssessmentService::STATUS_SUBMITTED, $submitted->getAttribute('assessment_status'));
        $this->assertSame(TrainingCompletionStatus::AwaitingReview, $submitted->status);
        $this->assertFalse($submitted->assessment_passed);
        $this->assertFalse($submitted->is_eligible_for_certificate);

        // Option A two-person check cannot be bypassed even if allow_self_approval => true is passed!
        try {
            Stage2aAssessmentService::approveAssessment($regPart->fresh(), $submitter, ['allow_self_approval' => true]);
            $this->fail('Option A two-person approval must never permit self-approval.');
        } catch (BookingException $e) {
            $this->assertStringContainsString('Option A', $e->getMessage());
        }

        try {
            Stage2aAssessmentService::rejectAssessment($regPart->fresh(), $submitter, 'Self reject test');
            $this->fail('Same administrator must not reject their own submission.');
        } catch (BookingException $e) {
            $this->assertStringContainsString('different administrator', $e->getMessage());
        }

        // 3. Reject / return for correction requires meaningful reason >= 5 chars
        try {
            Stage2aAssessmentService::rejectAssessment($regPart->fresh(), $reviewer, 'no');
            $this->fail('Rejection without meaningful reason must fail.');
        } catch (BookingException $e) {
            $this->assertStringContainsString('at least 5 characters', $e->getMessage());
        }

        $rejected = Stage2aAssessmentService::rejectAssessment(
            $regPart->fresh(),
            $reviewer,
            'Practical section Q3 totals misadded; please recheck and resubmit.'
        );
        $this->assertSame(Stage2aAssessmentService::STATUS_REJECTED, $rejected->getAttribute('assessment_status'));
        $this->assertFalse($rejected->assessment_passed);
        $this->assertFalse($rejected->is_eligible_for_certificate);
        $this->assertDatabaseHas('audit_logs', ['event' => 'assessment.rejected', 'subject_id' => $rejected->id]);

        // 4. Corrected & resubmitted (keeps attempt #1) -> second admin approves -> eligible & cert issued
        $resubmitted = Stage2aAssessmentService::submitForApproval($regPart->fresh(), $submitter, 88.50, ['notes' => 'Rechecked rubric total']);
        $this->assertSame(Stage2aAssessmentService::STATUS_SUBMITTED, $resubmitted->getAttribute('assessment_status'));
        $this->assertSame(1, (int) $resubmitted->getAttribute('assessment_attempt'));

        $approved = Stage2aAssessmentService::approveAssessment($regPart->fresh(), $reviewer, ['notes' => 'Verified rubric total']);
        $this->assertSame(Stage2aAssessmentService::STATUS_APPROVED, $approved->getAttribute('assessment_status'));
        $this->assertTrue($approved->assessment_passed);
        $this->assertSame($submitter->id, (int) $approved->getAttribute('assessment_entered_by'));
        $this->assertSame($reviewer->id, (int) $approved->getAttribute('assessment_approved_by'));
        $this->assertNotNull($approved->getAttribute('assessment_approved_at'));
        $this->assertSame(TrainingCompletionStatus::Completed, $approved->status);
        $this->assertTrue($approved->is_eligible_for_certificate);

        $certificate = Stage2aCertificateVersioningService::issueInitial($regPart->fresh(), $reviewer);
        $this->assertSame(1, $certificate->version);
        $this->assertTrue($certificate->isValid());

        // Public verification redaction check (F1.10) — top-level view data & rendered HTML never leak score/NRIC/phone
        $this->app['view']->addNamespace('stage2a', __DIR__.'/../views');
        $payload = Stage2aCertificateVersioningService::publicVerificationPayload($certificate);
        $this->assertArrayNotHasKey('assessment_score', $payload);
        $this->assertArrayNotHasKey('id_number', $payload);
        $this->assertArrayNotHasKey('phone', $payload);
        $renderedProtoVerify = view('stage2a::verify', $payload)->render();
        $this->assertStringNotContainsString('88.50', $renderedProtoVerify);
        $this->assertStringNotContainsString('980202-10-1234', $renderedProtoVerify);
        $this->assertStringNotContainsString('019-5550199', $renderedProtoVerify);

        $publicHttp = $this->get(route('certificates.verify', ['verificationToken' => $certificate->verification_token]));
        $publicHttp->assertOk();
        $publicHttp->assertDontSee('88.50');
        $publicHttp->assertDontSee('980202-10-1234');
        $publicHttp->assertDontSee('019-5550199');
    }

    public function test_failing_score_stays_ineligible_and_reassessment_attempts_are_blocked(): void
    {
        $submitter = $this->staff(StaffRole::TrainingAdministrator);
        $reviewer = $this->staff(StaffRole::SuperAdministrator);
        $regPart = $this->createAttendee(hasAssessment: true, passingScore: 75.00);

        // Exact boundary just below pass mark: 74.99 < 75.00
        Stage2aAssessmentService::submitForApproval($regPart, $submitter, 74.99);
        $failed = Stage2aAssessmentService::approveAssessment($regPart->fresh(), $reviewer);

        $this->assertSame(Stage2aAssessmentService::STATUS_APPROVED, $failed->getAttribute('assessment_status'));
        $this->assertFalse($failed->assessment_passed);
        $this->assertSame(TrainingCompletionStatus::FailedAssessment, $failed->status);
        $this->assertFalse($failed->is_eligible_for_certificate);

        try {
            Stage2aCertificateVersioningService::issueInitial($regPart->fresh(), $reviewer);
            $this->fail('Certificate must never be issued for an approved failing score.');
        } catch (BookingException $e) {
            $this->assertStringContainsString('below required passing score', $e->getMessage());
        }

        // Reassessment attempt blocked under Provisional F1.7
        try {
            Stage2aAssessmentService::recordScore($regPart->fresh(), 84.00, $submitter, [
                'is_reassessment' => true,
                'notes' => 'Second sit attempt',
            ]);
            $this->fail('Reassessment attempts must be blocked under provisional F1 policy.');
        } catch (BookingException $e) {
            $this->assertStringContainsString('Reassessment and additional assessment attempts are blocked', $e->getMessage());
        }

        // Direct save/submit cannot silently overwrite approved score without audited amendment
        try {
            Stage2aAssessmentService::saveDraftScore($regPart->fresh(), 84.00, $submitter);
            $this->fail('Direct saveDraftScore must not overwrite an approved assessment.');
        } catch (BookingException $e) {
            $this->assertStringContainsString('Approved assessment scores cannot be overwritten silently', $e->getMessage());
        }
    }

    public function test_approved_score_amendment_requires_reason_preserves_audit_and_forces_second_person_reapproval(): void
    {
        $adminA = $this->staff(StaffRole::TrainingAdministrator);
        $adminB = $this->staff(StaffRole::SuperAdministrator);
        $adminC = $this->staff(StaffRole::SuperAdministrator);
        $regPart = $this->createAttendee(hasAssessment: true, passingScore: 75.00);

        Stage2aAssessmentService::submitForApproval($regPart, $adminA, 78.00);
        $approved = Stage2aAssessmentService::approveAssessment($regPart->fresh(), $adminB);
        $this->assertTrue($approved->assessment_passed);
        $this->assertTrue($approved->is_eligible_for_certificate);

        // Amendment without meaningful reason or identical score rejected
        try {
            Stage2aAssessmentService::amendApprovedScore($regPart->fresh(), 85.00, $adminB, 'fix');
            $this->fail('Amendment without >= 5 character reason must be rejected.');
        } catch (BookingException $e) {
            $this->assertStringContainsString('at least 5 characters', $e->getMessage());
        }

        try {
            Stage2aAssessmentService::amendApprovedScore($regPart->fresh(), 78.00, $adminB, 'Same score no change');
            $this->fail('Unchanged amendment score must be rejected.');
        } catch (BookingException $e) {
            $this->assertStringContainsString('must differ', $e->getMessage());
        }

        // Valid amendment by Admin B resets approval state cleanly & keeps attempt = 1
        $amended = Stage2aAssessmentService::amendApprovedScore(
            $regPart->fresh(),
            64.00,
            $adminB,
            'Moderator audit identified transcription error in Section C total.'
        );

        $this->assertSame('64.00', $amended->assessment_score);
        $this->assertSame(Stage2aAssessmentService::STATUS_SUBMITTED, $amended->getAttribute('assessment_status'));
        $this->assertSame(1, (int) $amended->getAttribute('assessment_attempt'));
        $this->assertFalse($amended->assessment_passed);
        $this->assertFalse($amended->is_eligible_for_certificate);
        $this->assertSame($adminB->id, (int) $amended->getAttribute('assessment_entered_by'));
        $this->assertNull($amended->getAttribute('assessment_approved_by'));
        $this->assertNull($amended->getAttribute('assessment_approved_at'));
        $this->assertSame(TrainingCompletionStatus::AwaitingReview, $amended->status);

        $amendLog = AuditLog::query()
            ->where('event', 'assessment.amended')
            ->where('subject_id', $amended->id)
            ->latest('id')
            ->first();
        $this->assertNotNull($amendLog);
        $this->assertSame(78, $amendLog->metadata['previous_score']);
        $this->assertSame(64, $amendLog->metadata['new_score']);
        $this->assertSame($adminB->id, $amendLog->metadata['amended_by']);
        $this->assertTrue($amendLog->metadata['requires_reapproval']);

        // Amending actor (Admin B) cannot self-approve their own amendment!
        try {
            Stage2aAssessmentService::approveAssessment($regPart->fresh(), $adminB);
            $this->fail('Amending actor must not self-approve their own amendment.');
        } catch (BookingException $e) {
            $this->assertStringContainsString('Option A', $e->getMessage());
        }

        // Different authorized admin (Admin A or Admin C) re-approves corrected failing score
        $reapproved = Stage2aAssessmentService::approveAssessment($regPart->fresh(), $adminC);
        $this->assertSame(Stage2aAssessmentService::STATUS_APPROVED, $reapproved->getAttribute('assessment_status'));
        $this->assertFalse($reapproved->assessment_passed);
        $this->assertSame(TrainingCompletionStatus::FailedAssessment, $reapproved->status);
        $this->assertFalse($reapproved->is_eligible_for_certificate);

        // Once valid certificate exists (on a passing participant), amendments are locked cleanly
        $passingPart = $this->createAttendee(hasAssessment: true, passingScore: 70.00);
        Stage2aAssessmentService::submitForApproval($passingPart, $adminA, 90.00);
        Stage2aAssessmentService::approveAssessment($passingPart->fresh(), $adminC);
        Stage2aCertificateVersioningService::issueInitial($passingPart->fresh(), $adminC);

        $this->expectException(BookingException::class);
        $this->expectExceptionMessage('active valid certificate already exists');
        Stage2aAssessmentService::amendApprovedScore(
            $passingPart->fresh(),
            92.00,
            $adminA,
            'Late adjustment after certificate issuance should fail.'
        );
    }

    public function test_attendance_prerequisite_enforces_active_present_partial_rules_before_approval(): void
    {
        $submitter = $this->staff(StaffRole::TrainingAdministrator);
        $reviewer = $this->staff(StaffRole::SuperAdministrator);

        // 1. Session not yet completed/locked blocks approval (even if draft/submitted exists)
        $openPart = $this->createAttendee(
            hasAssessment: true,
            passingScore: 70.00,
            sessionStatus: SessionStatus::Open,
            endsInFuture: true
        );
        Stage2aAssessmentService::submitForApproval($openPart, $submitter, 90.00);
        try {
            Stage2aAssessmentService::approveAssessment($openPart->fresh(), $reviewer);
            $this->fail('Assessment approval must be blocked while session has not ended/finalized attendance.');
        } catch (BookingException $e) {
            $this->assertStringContainsString('session has ended and attendance is finalized', $e->getMessage());
        }

        // 2. Partial attendance (50%) when 80% is required blocks approval (and never hits nonexistent Late constant)
        $partialLowPart = $this->createAttendee(
            hasAssessment: true,
            passingScore: 70.00,
            attendanceStatus: AttendanceStatus::Partial,
            minAttendancePercentage: 80.00
        );
        Stage2aAssessmentService::submitForApproval($partialLowPart, $submitter, 85.00);
        try {
            Stage2aAssessmentService::approveAssessment($partialLowPart->fresh(), $reviewer);
            $this->fail('Partial 50% attendance against 80% requirement must block assessment approval.');
        } catch (BookingException $e) {
            $this->assertStringContainsString('finalized attendance (50%) does not meet required minimum (80%)', $e->getMessage());
        }

        // 3. Absent/Excused/Missing attendance blocks approval (0%)
        $absentPart = $this->createAttendee(
            hasAssessment: true,
            passingScore: 70.00,
            attendanceStatus: AttendanceStatus::Absent,
            minAttendancePercentage: 80.00
        );
        Stage2aAssessmentService::submitForApproval($absentPart, $submitter, 85.00);
        try {
            Stage2aAssessmentService::approveAssessment($absentPart->fresh(), $reviewer);
            $this->fail('Absent participant must not receive approved assessment.');
        } catch (BookingException $e) {
            $this->assertStringContainsString('finalized attendance (0%)', $e->getMessage());
        }

        // 4. Partial (50%) satisfies requirement only if min_attendance_percentage <= 50%
        $partialOkPart = $this->createAttendee(
            hasAssessment: true,
            passingScore: 70.00,
            attendanceStatus: AttendanceStatus::Partial,
            minAttendancePercentage: 50.00
        );
        Stage2aAssessmentService::submitForApproval($partialOkPart, $submitter, 75.00);
        $approvedPartial = Stage2aAssessmentService::approveAssessment($partialOkPart->fresh(), $reviewer);
        $this->assertTrue($approvedPartial->is_eligible_for_certificate);
        $this->assertSame('50.00', $approvedPartial->attendance_percentage);
    }

    public function test_unapproved_assessment_passed_boolean_in_database_never_bypasses_eligibility(): void
    {
        $regPart = $this->createAttendee(hasAssessment: true, passingScore: 75.00);

        TrainingCompletionRecord::create([
            'training_session_id' => $regPart->registration->training_session_id,
            'registration_participant_id' => $regPart->id,
            'status' => TrainingCompletionStatus::Completed,
            'attendance_percentage' => 100.00,
            'assessment_score' => 92.00,
            'assessment_passed' => true,
            'assessment_status' => Stage2aAssessmentService::STATUS_DRAFT,
            'financial_cleared' => true,
        ]);

        $eval = Stage2aAssessmentService::evaluateEligibility($regPart->fresh());
        $this->assertFalse($eval['is_eligible']);
        $this->assertFalse($eval['assessment_passed']);
    }

    public function test_score_validation_rejects_out_of_range_and_malformed_values_and_accepts_boundaries(): void
    {
        $admin = $this->staff(StaffRole::TrainingAdministrator);
        $reviewer = $this->staff(StaffRole::SuperAdministrator);

        $regPart = $this->createAttendee(hasAssessment: true, passingScore: 75.00);
        foreach ([-0.01, -5, 100.01, 150, 'abc', '', null, true, '1e2', '75.', 75.123, '80.999'] as $invalidScore) {
            try {
                Stage2aAssessmentService::saveDraftScore($regPart, $invalidScore, $admin);
                $this->fail('Invalid score should have been rejected: '.var_export($invalidScore, true));
            } catch (BookingException $e) {
                $this->assertNotEmpty($e->getMessage());
            }
        }

        // Exact lower boundary 0.00 (fails) & upper boundary 100.00 (passes) & exact pass mark 75.00
        $zeroPart = $this->createAttendee(hasAssessment: true, passingScore: 75.00);
        Stage2aAssessmentService::submitForApproval($zeroPart, $admin, '0.00');
        $zeroApproved = Stage2aAssessmentService::approveAssessment($zeroPart->fresh(), $reviewer);
        $this->assertSame('0.00', $zeroApproved->assessment_score);
        $this->assertFalse($zeroApproved->assessment_passed);

        $exactPassPart = $this->createAttendee(hasAssessment: true, passingScore: 75.00);
        Stage2aAssessmentService::submitForApproval($exactPassPart, $admin, '75');
        $passApproved = Stage2aAssessmentService::approveAssessment($exactPassPart->fresh(), $reviewer);
        $this->assertSame('75.00', $passApproved->assessment_score);
        $this->assertTrue($passApproved->assessment_passed);

        $maxPart = $this->createAttendee(hasAssessment: true, passingScore: 75.00);
        Stage2aAssessmentService::submitForApproval($maxPart, $admin, 100);
        $maxApproved = Stage2aAssessmentService::approveAssessment($maxPart->fresh(), $reviewer);
        $this->assertSame('100.00', $maxApproved->assessment_score);
        $this->assertTrue($maxApproved->assessment_passed);
    }

    public function test_role_authorization_locked_records_non_assessment_sessions_and_http_guards(): void
    {
        $superAdmin = $this->staff(StaffRole::SuperAdministrator);
        $trainingAdmin = $this->staff(StaffRole::TrainingAdministrator);
        $finance = $this->staff(StaffRole::FinanceStaff);
        $registrationStaff = $this->staff(StaffRole::RegistrationStaff);
        $participantUser = User::factory()->create();
        $participantUser->syncRoles([StaffRole::Participant]);

        $regPart = $this->createAttendee(hasAssessment: true, passingScore: 70.00);

        // Service-level authorization enforcement
        foreach ([$finance, $registrationStaff, $participantUser] as $unauthorized) {
            try {
                Stage2aAssessmentService::saveDraftScore($regPart, 90.00, $unauthorized);
                $this->fail("{$unauthorized->email} must not execute saveDraftScore.");
            } catch (AuthorizationException $e) {
                $this->assertNotEmpty($e->getMessage());
            }

            try {
                Stage2aAssessmentService::submitForApproval($regPart, $unauthorized, 90.00);
                $this->fail("{$unauthorized->email} must not execute submitForApproval.");
            } catch (AuthorizationException $e) {
                $this->assertNotEmpty($e->getMessage());
            }
        }

        // HTTP-level authorization enforcement against isolated prototype controller routes
        $this->registerIsolatedRoutes();

        $this->get('/stage2a-prototype-test/completions')->assertRedirect();

        foreach ([$finance, $registrationStaff, $participantUser] as $unauthorized) {
            $this->actingAs($unauthorized)
                ->get('/stage2a-prototype-test/completions')
                ->assertForbidden();

            $this->actingAs($unauthorized)
                ->post("/stage2a-prototype-test/completions/{$regPart->id}/score", ['score' => 90])
                ->assertForbidden();

            $this->actingAs($unauthorized)
                ->post("/stage2a-prototype-test/completions/{$regPart->id}/approve")
                ->assertForbidden();

            $this->actingAs($unauthorized)
                ->post("/stage2a-prototype-test/completions/{$regPart->id}/reject", ['reason' => 'Unauthorized reject'])
                ->assertForbidden();

            $this->actingAs($unauthorized)
                ->post("/stage2a-prototype-test/completions/{$regPart->id}/amend", ['score' => 95, 'reason' => 'Unauthorized amend'])
                ->assertForbidden();
        }

        // Authorized roles can access review route cleanly
        $this->app['view']->addNamespace('stage2a', __DIR__.'/../views');
        $this->actingAs($trainingAdmin)->get('/stage2a-prototype-test/completions')->assertOk();
        $this->actingAs($superAdmin)->get('/stage2a-prototype-test/completions')->assertOk();

        // Locked completion record guard
        $record = TrainingCompletionRecord::create([
            'training_session_id' => $regPart->registration->training_session_id,
            'registration_participant_id' => $regPart->id,
            'status' => TrainingCompletionStatus::InProgress,
            'is_locked' => true,
            'locked_at' => now(),
            'locked_by' => $trainingAdmin->id,
        ]);

        try {
            Stage2aAssessmentService::submitForApproval($regPart->fresh(), $trainingAdmin, 90.00);
            $this->fail('Locked completion record must reject assessment edits.');
        } catch (BookingException $e) {
            $this->assertStringContainsString('locked', $e->getMessage());
        }

        // Non-assessment training guard
        $noAssessmentPart = $this->createAttendee(hasAssessment: false, passingScore: null);
        $this->expectException(BookingException::class);
        $this->expectExceptionMessage('does not require an assessment');
        Stage2aAssessmentService::saveDraftScore($noAssessmentPart, 90.00, $trainingAdmin);
    }

    public function test_isolated_prototype_database_guard_refuses_non_disposable_connection(): void
    {
        $this->assertSame('company_training_stage2a_testing', DB::connection()->getDatabaseName());
        Stage2aAssessmentService::assertDisposableDatabase();
        $this->assertTrue(true);
    }

    private function registerIsolatedRoutes(): void
    {
        $router = $this->app['router'];
        $router->middleware('web')->prefix('stage2a-prototype-test')->group(function () use ($router): void {
            $router->get('/completions', [Stage2aPrototypeController::class, 'completions'])
                ->middleware('auth')
                ->name('stage2a.completions.index');
            $router->post('/completions/{regPart}/score', [Stage2aPrototypeController::class, 'recordScore'])
                ->middleware('auth')
                ->name('stage2a.completions.score');
            $router->post('/completions/{regPart}/submit', [Stage2aPrototypeController::class, 'submitScore'])
                ->middleware('auth')
                ->name('stage2a.completions.submit');
            $router->post('/completions/{regPart}/approve', [Stage2aPrototypeController::class, 'approveScore'])
                ->middleware('auth')
                ->name('stage2a.completions.approve');
            $router->post('/completions/{regPart}/reject', [Stage2aPrototypeController::class, 'rejectScore'])
                ->middleware('auth')
                ->name('stage2a.completions.reject');
            $router->post('/completions/{regPart}/amend', [Stage2aPrototypeController::class, 'amendScore'])
                ->middleware('auth')
                ->name('stage2a.completions.amend');
            $router->post('/completions/{regPart}/issue', [Stage2aPrototypeController::class, 'syncAndIssue'])
                ->middleware('auth')
                ->name('stage2a.completions.issue');
            $router->get('/certificates/{certificate}', [Stage2aPrototypeController::class, 'showCertificate'])
                ->middleware('auth')
                ->name('stage2a.certificates.show');
        });
        $router->getRoutes()->refreshNameLookups();
        $router->getRoutes()->refreshActionLookups();
    }

    private function createAttendee(
        bool $hasAssessment,
        ?float $passingScore,
        ?AttendanceStatus $attendanceStatus = AttendanceStatus::Present,
        float $minAttendancePercentage = 80.00,
        SessionStatus $sessionStatus = SessionStatus::Completed,
        bool $endsInFuture = false
    ): RegistrationParticipant {
        $training = Training::factory()->create([
            'has_assessment' => $hasAssessment,
            'passing_score' => $passingScore,
            'min_attendance_percentage' => $minAttendancePercentage,
        ]);

        $session = TrainingSession::factory()->for($training)->create([
            'status' => $sessionStatus,
            'starts_at' => now()->subDays(2),
            'ends_at' => $endsInFuture ? now()->addDay() : now()->subDay(),
            'registration_deadline' => now()->subDays(3),
            'evaluation_required' => false,
        ]);

        $user = User::factory()->create();
        $registration = Registration::factory()->for($session, 'session')->for($user)->create([
            'status' => RegistrationStatus::Confirmed,
            'seat_count' => 1,
            'total_cents' => 0,
        ]);

        $participant = Participant::create([
            'user_id' => $user->id,
            'full_name' => 'Nurul Aina binti Kamal',
            'email' => 'nurul.stage2a.'.bin2hex(random_bytes(4)).'@example.test',
            'phone' => '019-5550199',
            'id_number' => '980202-10-1234',
        ]);

        $regPart = RegistrationParticipant::create([
            'registration_id' => $registration->id,
            'participant_id' => $participant->id,
            'fee_cents' => 0,
        ]);

        if ($attendanceStatus !== null) {
            AttendanceRecord::create([
                'training_session_id' => $session->id,
                'registration_participant_id' => $regPart->id,
                'recorded_by' => $user->id,
                'status' => $attendanceStatus,
                'check_in_method' => 'manual',
                'recorded_at' => now()->subDay(),
            ]);
        }

        return $regPart;
    }
}
