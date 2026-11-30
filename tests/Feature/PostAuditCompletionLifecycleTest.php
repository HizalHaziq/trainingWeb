<?php

namespace Tests\Feature;

use App\Enums\TrainingCompletionStatus;
use App\Exceptions\BookingException;
use App\Models\Participant;
use App\Models\Registration;
use App\Models\RegistrationParticipant;
use App\Models\Training;
use App\Models\TrainingCompletionRecord;
use App\Models\TrainingSession;
use App\Services\CertificateEligibilityService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class PostAuditCompletionLifecycleTest extends TestCase
{
    use DatabaseTransactions;

    public function test_sync_holds_awaiting_review_until_staff_confirms_then_issues_verifiable_certificate(): void
    {
        Storage::fake('local');
        $staff = $this->staff();
        $part = $this->attendee();
        $record = CertificateEligibilityService::syncCompletionRecord($part, $staff);
        $this->assertSame(TrainingCompletionStatus::AwaitingReview, $record->status);
        $this->assertFalse($record->is_eligible_for_certificate);
        $this->assertNull($record->approved_at);

        $approved = CertificateEligibilityService::approveCompletion($part, $staff, 'Confirmed against trainer sign-off');
        $this->assertSame(TrainingCompletionStatus::Completed, $approved->status);
        $this->assertTrue($approved->isApproved());
        $this->assertTrue($approved->is_eligible_for_certificate);

        $certificate = CertificateEligibilityService::issueCertificate($part->fresh(), $staff);
        $this->get(route('certificates.verify', $certificate->verification_token))->assertOk()->assertSee('Valid certificate');
        $this->assertDatabaseHas('audit_logs', ['event' => 'completion.synchronized', 'subject_id' => $record->id]);
        $this->assertDatabaseHas('audit_logs', ['event' => 'completion.approved', 'subject_id' => $approved->id]);
    }

    #[TestWith(['completed'])]
    #[TestWith(['exempted'])]
    public function test_unapproved_completed_or_exempted_record_does_not_unlock_a_certificate(string $status): void
    {
        $part = $this->attendee();
        TrainingCompletionRecord::create([
            'training_session_id' => $part->registration->training_session_id,
            'registration_participant_id' => $part->id,
            'status' => $status,
            'approved_by' => null,
            'approved_at' => null,
        ]);

        $record = CertificateEligibilityService::syncCompletionRecord($part);
        $this->assertFalse($record->is_eligible_for_certificate);
        $this->assertFalse(CertificateEligibilityService::evaluate($part->fresh())['criteria']['completion']['passed']);
    }

    public function test_marking_not_completed_revokes_eligibility_and_clears_approval(): void
    {
        $staff = $this->staff();
        $part = $this->attendee();
        $approved = CertificateEligibilityService::approveCompletion($part, $staff);
        $this->assertTrue($approved->is_eligible_for_certificate);

        $reverted = CertificateEligibilityService::markNotCompleted($part, $staff, 'Incomplete final deliverable');
        $this->assertSame(TrainingCompletionStatus::NotCompleted, $reverted->status);
        $this->assertFalse($reverted->isApproved());
        $this->assertFalse($reverted->is_eligible_for_certificate);
        $this->assertDatabaseHas('audit_logs', ['event' => 'completion.marked_not_completed', 'subject_id' => $reverted->id]);
    }

    #[TestWith(['awaiting_review'])]
    #[TestWith(['not_completed'])]
    #[TestWith(['failed_assessment'])]
    public function test_sync_preserves_explicit_administrative_completion_gates(string $status): void
    {
        $part = $this->attendee();
        $record = TrainingCompletionRecord::create(['training_session_id' => $part->registration->training_session_id, 'registration_participant_id' => $part->id, 'status' => $status]);
        $result = CertificateEligibilityService::syncCompletionRecord($part, $this->staff());
        $this->assertSame($status, $result->status->value);
        $this->assertFalse($result->is_eligible_for_certificate);
        $this->assertNull($record->fresh()->approved_at);
    }

    public function test_a_required_unpassed_assessment_blocks_even_staff_confirmed_completion(): void
    {
        $staff = $this->staff();
        $part = $this->attendee();
        $part->registration->session->training->update(['has_assessment' => true, 'passing_score' => 70]);
        $record = CertificateEligibilityService::approveCompletion($part, $staff);
        $this->assertFalse($record->is_eligible_for_certificate);
        $this->assertFalse(CertificateEligibilityService::evaluate($part->fresh())['criteria']['assessment']['passed']);
    }

    public function test_a_future_session_is_not_concluded_even_when_marked_closed(): void
    {
        $staff = $this->staff();
        $part = $this->attendee();
        $part->registration->session->update(['ends_at' => now()->addDay()]);
        $this->assertFalse(CertificateEligibilityService::evaluate($part->fresh())['is_eligible']);
        $this->expectException(BookingException::class);
        CertificateEligibilityService::approveCompletion($part, $staff);
    }

    public function test_locked_completions_are_not_automatically_modified_and_refuse_approval_changes(): void
    {
        $staff = $this->staff();
        $part = $this->attendee();
        $record = TrainingCompletionRecord::create(['training_session_id' => $part->registration->training_session_id, 'registration_participant_id' => $part->id, 'status' => 'not_completed', 'is_locked' => true]);
        $original = $record->fresh()->getRawOriginal();
        CertificateEligibilityService::syncCompletionRecord($part, $staff);
        $this->assertSame($original, $record->fresh()->getRawOriginal());

        try {
            CertificateEligibilityService::approveCompletion($part, $staff);
            $this->fail('Locked completion records must refuse approval changes until reopened.');
        } catch (BookingException $exception) {
            $this->assertStringContainsString('locked', $exception->getMessage());
        }

        $this->assertSame($original, $record->fresh()->getRawOriginal());
    }

    public function test_manual_certificate_requires_clean_scanner_result_and_preserves_reviewer(): void
    {
        Storage::fake('local');
        $part = $this->attendee();
        $reviewer = $this->staff();
        $issuer = $this->staff();
        $original = CertificateEligibilityService::approveCompletion($part, $reviewer, 'Trainer evidence checked', TrainingCompletionStatus::Exempted);
        config(['training.malware_scanner_binary' => '']);
        try {
            CertificateEligibilityService::issueManualCertificate($part, $issuer, $this->pdfUpload());
            $this->fail('Unscanned manual PDF accepted');
        } catch (BookingException $exception) {
            $this->assertStringContainsString('scanner', $exception->getMessage());
        }
        $this->assertNull($part->fresh()->certificate);
        config(['training.malware_scanner_binary' => '/test-fixtures/certificate-scanner']);
        Process::fake(['*certificate-scanner*' => Process::result(exitCode: 0)]);
        $certificate = CertificateEligibilityService::issueManualCertificate($part, $issuer, $this->pdfUpload());
        $this->assertSame('clean', $certificate->malware_scan_status);
        $this->assertSame($original->getRawOriginal('approved_at'), $original->fresh()->getRawOriginal('approved_at'));
        $this->assertSame($reviewer->id, $original->fresh()->approved_by);
        $this->assertSame(TrainingCompletionStatus::Exempted, $original->fresh()->status);
        Storage::disk('local')->assertExists($certificate->file_path);
    }

    public function test_viewing_completion_management_does_not_rewrite_historical_records(): void
    {
        $part = $this->attendee();
        $record = TrainingCompletionRecord::create(['training_session_id' => $part->registration->training_session_id, 'registration_participant_id' => $part->id, 'status' => 'not_started']);
        $original = $record->fresh()->getRawOriginal();
        $this->actingAs($this->staff())->get('/admin/completions?session='.$record->training_session_id)->assertOk();
        $this->assertSame($original, $record->fresh()->getRawOriginal());
    }

    public function test_locked_unapproved_completion_does_not_become_eligible(): void
    {
        $part = $this->attendee();
        TrainingCompletionRecord::create(['training_session_id' => $part->registration->training_session_id, 'registration_participant_id' => $part->id, 'status' => 'not_started', 'is_locked' => true]);
        $this->assertFalse(CertificateEligibilityService::evaluate($part->fresh())['is_eligible']);
    }

    public function test_finalized_session_without_approved_completion_cannot_generate_an_implicit_record(): void
    {
        $part = $this->attendee();
        $part->registration->session->update(['completion_finalized_at' => now()]);
        $record = CertificateEligibilityService::syncCompletionRecord($part, $this->staff());
        $this->assertFalse($record->exists);
        $this->assertFalse(CertificateEligibilityService::evaluate($part->fresh())['is_eligible']);
    }

    private function attendee(): RegistrationParticipant
    {
        $training = Training::factory()->create(['has_assessment' => false]);
        $session = TrainingSession::factory()->for($training)->create(['status' => 'closed', 'starts_at' => now()->subDays(2), 'ends_at' => now()->subDay(), 'registration_deadline' => now()->subDays(3), 'evaluation_required' => false]);
        $registration = Registration::factory()->for($session, 'session')->create(['status' => 'confirmed']);
        $participant = Participant::factory()->create(['email' => 'completion-stage1@example.test']);

        return RegistrationParticipant::create(['registration_id' => $registration->id, 'participant_id' => $participant->id, 'fee_cents' => 0]);
    }
}
