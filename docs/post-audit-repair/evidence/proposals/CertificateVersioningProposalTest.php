<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\StaffRole;
use App\Exceptions\BookingException;
use App\Models\AttendanceRecord;
use App\Models\Certificate;
use App\Models\Participant;
use App\Models\Registration;
use App\Models\RegistrationParticipant;
use App\Models\Training;
use App\Models\TrainingSession;
use App\Services\CertificateEligibilityService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class CertificateVersioningProposalTest extends TestCase
{
    use DatabaseTransactions;

    public function test_original_and_reissued_certificates_have_independent_verifiable_identities(): void
    {
        [$old, $staff] = $this->certificate();
        $number = $old->number;
        $token = $old->verification_token;
        $reissue = require __DIR__.'/certificate-versioning-prototype.php';
        $new = $reissue($old, $staff, 'Fictional authorized reissue', (string) Str::uuid());
        $this->assertNotSame($old->id, $new->id);
        $this->assertNotSame($number, $new->number);
        $this->assertNotSame($token, $new->verification_token);
        $this->assertSame($old->id, $new->previous_certificate_id);
        $this->assertSame(2, $new->version);
        $this->assertSame($number, $old->fresh()->number);
        $this->assertSame($token, $old->fresh()->verification_token);
        $this->get(route('certificates.verify', $token))->assertOk()->assertSee('Certificate Has Been Revoked');
        $this->get(route('certificates.verify', $new->verification_token))->assertOk()->assertSee('Valid Certificate of Completion');
    }

    public function test_identical_request_is_idempotent(): void
    {
        [$old, $staff] = $this->certificate();
        $reissue = require __DIR__.'/certificate-versioning-prototype.php';
        $request = (string) Str::uuid();
        $first = $reissue($old, $staff, 'Fictional reissue reason', $request);
        $retry = $reissue($old, $staff, 'Fictional reissue reason', $request);
        $this->assertSame($first->id, $retry->id);
        $this->assertSame(2, Certificate::where('registration_participant_id', $old->registration_participant_id)->count());
    }

    public function test_a_second_stale_request_cannot_branch_the_history(): void
    {
        [$old, $staff] = $this->certificate();
        $reissue = require __DIR__.'/certificate-versioning-prototype.php';
        $reissue($old, $staff, 'Fictional reissue reason', (string) Str::uuid());
        $this->expectException(BookingException::class);
        $reissue($old, $staff, 'Fictional duplicate decision', (string) Str::uuid());
    }

    public function test_unauthorized_staff_cannot_reissue(): void
    {
        [$old] = $this->certificate();
        $reissue = require __DIR__.'/certificate-versioning-prototype.php';
        $this->expectException(AuthorizationException::class);
        $reissue($old, $this->staff(StaffRole::FinanceStaff), 'Unauthorized fictional action', (string) Str::uuid());
    }

    public function test_schema_rejects_two_current_certificates_for_one_attendee(): void
    {
        [$old] = $this->certificate();
        $duplicate = $old->replicate(['number', 'verification_token', 'current_attendee_id']);
        $duplicate->forceFill(['version' => 2, 'is_current' => true, 'number' => 'SYNTHETIC-DUPLICATE', 'verification_token' => (string) Str::uuid()]);
        $this->expectException(QueryException::class);
        $duplicate->save();
    }

    public function test_schema_rejects_duplicate_version_numbers(): void
    {
        [$old] = $this->certificate();
        $duplicate = $old->replicate(['number', 'verification_token', 'current_attendee_id']);
        $duplicate->forceFill(['version' => 1, 'is_current' => false, 'number' => 'SYNTHETIC-DUPLICATE', 'verification_token' => (string) Str::uuid()]);
        $this->expectException(QueryException::class);
        $duplicate->save();
    }

    public function test_reissue_preserves_original_pdf_and_snapshot(): void
    {
        [$old, $staff] = $this->certificate();
        $snapshot = $old->fresh()->snapshot;
        $pdf = Storage::disk('local')->get($old->file_path);
        $reissue = require __DIR__.'/certificate-versioning-prototype.php';
        $new = $reissue($old, $staff, 'Fictional reissue reason', (string) Str::uuid());
        $this->assertSame($snapshot, $old->fresh()->snapshot);
        $this->assertSame($pdf, Storage::disk('local')->get($old->file_path));
        $this->assertNotSame($old->file_path, $new->file_path);
        $this->assertTrue(Storage::disk('local')->exists($new->file_path));
    }

    public function test_three_versions_form_a_linear_history_with_one_current_identity(): void
    {
        [$old, $staff] = $this->certificate();
        $reissue = require __DIR__.'/certificate-versioning-prototype.php';
        $second = $reissue($old, $staff, 'Fictional first reissue', (string) Str::uuid());
        $third = $reissue($second, $staff, 'Fictional second reissue', (string) Str::uuid());
        $this->assertSame($second->id, $third->previous_certificate_id);
        $this->assertSame(3, $third->version);
        $this->assertSame(1, Certificate::where('registration_participant_id', $old->registration_participant_id)->where('is_current', true)->count());
        $this->assertFalse($old->fresh()->isValid());
        $this->assertFalse($second->fresh()->isValid());
        $this->assertTrue($third->isValid());
    }

    public function test_rollback_refuses_to_discard_created_versions(): void
    {
        [$old, $staff] = $this->certificate();
        $reissue = require __DIR__.'/certificate-versioning-prototype.php';
        $reissue($old, $staff, 'Fictional reissue reason', (string) Str::uuid());
        $migration = require __DIR__.'/2026_11_12_040101_prepare_certificate_version_history.php';
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('Rollback would lose certificate versions');
        $migration->down();
    }

    private function certificate(): array
    {
        Storage::fake('local');
        $staff = $this->staff();
        $training = Training::factory()->create(['has_assessment' => false]);
        $session = TrainingSession::factory()->for($training)->create(['status' => 'closed', 'starts_at' => now()->subDays(2), 'ends_at' => now()->subDay(), 'registration_deadline' => now()->subDays(3)]);
        $reg = Registration::factory()->for($session, 'session')->create(['status' => 'confirmed']);
        $part = RegistrationParticipant::create(['registration_id' => $reg->id, 'participant_id' => Participant::factory()->create()->id, 'fee_cents' => 0]);
        AttendanceRecord::create(['training_session_id' => $session->id, 'registration_participant_id' => $part->id, 'status' => AttendanceStatus::Present, 'check_in_method' => 'manual', 'recorded_by' => $reg->user_id, 'recorded_at' => now()]);

        return [CertificateEligibilityService::issueCertificate($part, $staff), $staff];
    }
}
