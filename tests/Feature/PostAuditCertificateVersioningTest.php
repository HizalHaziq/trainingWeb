<?php

namespace Tests\Feature;

use App\Enums\TrainingCompletionStatus;
use App\Exceptions\BookingException;
use App\Models\Certificate;
use App\Models\Participant;
use App\Models\Registration;
use App\Models\RegistrationParticipant;
use App\Models\Training;
use App\Models\TrainingCompletionRecord;
use App\Models\TrainingSession;
use App\Services\CertificateEligibilityService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PostAuditCertificateVersioningTest extends TestCase
{
    use DatabaseTransactions;

    public function test_reissue_cannot_destroy_existing_identity_while_schema_approval_is_pending(): void
    {
        Storage::fake('local');
        $staff = $this->staff();
        $part = $this->eligibleAttendee();
        $certificate = CertificateEligibilityService::issueCertificate($part, $staff);
        $before = $certificate->fresh()->getRawOriginal();
        try {
            CertificateEligibilityService::issueCertificate($part->fresh(), $staff, ['allow_reissue' => true, 'force_override' => true, 'reissue_reason' => 'Fictional correction']);
            $this->fail('Reissue must fail safely until independent certificate versions can be retained.');
        } catch (BookingException $e) {
            $this->assertStringContainsString('versioning', $e->getMessage());
        }
        $this->assertSame($before, $certificate->fresh()->getRawOriginal());
        $this->assertNull($certificate->fresh()->previous_certificate_id);
        $this->assertSame(1, Certificate::where('registration_participant_id', $part->id)->count());
        $this->get(route('certificates.verify', $certificate->verification_token))->assertOk();
    }

    public function test_revoked_certificate_cannot_be_implicitly_overwritten_by_normal_issuance(): void
    {
        Storage::fake('local');
        $staff = $this->staff();
        $part = $this->eligibleAttendee();
        $certificate = CertificateEligibilityService::issueCertificate($part, $staff);
        CertificateEligibilityService::revokeCertificate($certificate, $staff, 'Fictional revocation');
        $before = $certificate->fresh()->getRawOriginal();
        try {
            CertificateEligibilityService::issueCertificate($part->fresh(), $staff);
            $this->fail('Normal issuance overwrote a historical revoked certificate.');
        } catch (BookingException) {
            $this->assertSame($before, $certificate->fresh()->getRawOriginal());
        }
        $this->get(route('certificates.verify', $certificate->verification_token))->assertOk()->assertSee('Revoked');
    }

    private function eligibleAttendee(): RegistrationParticipant
    {
        $training = Training::factory()->create(['has_assessment' => false]);
        $session = TrainingSession::factory()->for($training)->create(['status' => 'closed', 'starts_at' => now()->subDays(2), 'ends_at' => now()->subDay(), 'registration_deadline' => now()->subDays(3)]);
        $reg = Registration::factory()->for($session, 'session')->create(['status' => 'confirmed']);
        $part = RegistrationParticipant::create(['registration_id' => $reg->id, 'participant_id' => Participant::factory()->create()->id, 'fee_cents' => 0]);
        TrainingCompletionRecord::create([
            'training_session_id' => $session->id,
            'registration_participant_id' => $part->id,
            'status' => TrainingCompletionStatus::Completed,
            'financial_cleared' => true,
            'approved_by' => $reg->user_id,
            'approved_at' => now(),
            'is_eligible_for_certificate' => true,
        ]);

        return $part;
    }
}
