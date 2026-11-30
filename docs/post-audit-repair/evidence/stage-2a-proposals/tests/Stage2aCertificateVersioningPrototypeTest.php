<?php

namespace Tests\Stage2a;

use App\Enums\AttendanceStatus;
use App\Enums\RegistrationStatus;
use App\Enums\SessionStatus;
use App\Enums\StaffRole;
use App\Exceptions\BookingException;
use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\Participant;
use App\Models\Registration;
use App\Models\RegistrationParticipant;
use App\Models\Training;
use App\Models\TrainingSession;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Stage2aProposals\Stage2aCertificateStatus;
use Stage2aProposals\Stage2aCertificateVersioningService;
use Tests\TestCase;

class Stage2aCertificateVersioningPrototypeTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_three_version_reissue_chain_preserves_pdfs_tokens_and_distinguishes_superseded_from_revoked(): void
    {
        $admin = $this->staff(StaffRole::SuperAdministrator);
        $regPart = $this->createEligibleAttendee();

        // v1 initial issuance
        $v1 = Stage2aCertificateVersioningService::issueInitial($regPart, $admin);
        $this->assertSame(1, $v1->version);
        $this->assertTrue($v1->is_current);
        $this->assertSame(Stage2aCertificateStatus::Valid, $v1->status);
        $this->assertNotEmpty($v1->file_path);
        $this->assertTrue(Storage::disk('local')->exists($v1->file_path));

        $v1OriginalPath = $v1->file_path;
        $v1OriginalPdfSha = hash('sha256', Storage::disk('local')->get($v1OriginalPath));
        $v1OriginalToken = $v1->verification_token;
        $v1OriginalNumber = $v1->number;

        // Implicit overwrite via issueInitial must be refused
        try {
            Stage2aCertificateVersioningService::issueInitial($regPart->fresh(), $admin);
            $this->fail('Duplicate initial issuance must be refused.');
        } catch (BookingException $e) {
            $this->assertStringContainsString('Historical records cannot be overwritten', $e->getMessage());
        }

        // v1 -> v2 authorized reissue
        $reissue1 = Stage2aCertificateVersioningService::reissue(
            $v1,
            $admin,
            'Typographical correction on participant middle initial.',
            (string) Str::uuid(),
            $v1->id
        );
        $this->assertFalse($reissue1['idempotent']);

        $v1After = $reissue1['previous'];
        $v2 = $reissue1['current'];

        $this->assertSame(Stage2aCertificateStatus::Superseded, $v1After->status);
        $this->assertFalse($v1After->is_current);
        $this->assertNull($v1After->revoked_at);
        $this->assertNull($v1After->revocation_reason);
        $this->assertNotNull($v1After->superseded_at);
        $this->assertSame($v2->id, (int) $v1After->superseded_by_certificate_id);

        $this->assertSame(2, $v2->version);
        $this->assertTrue($v2->is_current);
        $this->assertSame($v1->id, (int) $v2->previous_certificate_id);
        $this->assertNotSame($v1OriginalNumber, $v2->number);
        $this->assertNotSame($v1OriginalToken, $v2->verification_token);
        $this->assertNotSame($v1OriginalPath, $v2->file_path);

        // Original v1 PDF file bytes & SHA256 remain completely unchanged!
        $this->assertSame($v1OriginalPdfSha, hash('sha256', Storage::disk('local')->get($v1OriginalPath)));
        $this->assertTrue(Storage::disk('local')->exists($v2->file_path));

        // v2 -> v3 reissue
        $reissue2 = Stage2aCertificateVersioningService::reissue(
            $v2,
            $admin,
            'Updated signatory title approved by academy director.'
        );
        $v3 = $reissue2['current'];
        $this->assertSame(3, $v3->version);
        $this->assertTrue($v3->is_current);
        $this->assertSame($v2->id, (int) $v3->previous_certificate_id);

        $history = Stage2aCertificateVersioningService::historyForAttendee($regPart->id);
        $this->assertCount(3, $history);
        $this->assertSame([3, 2, 1], $history->pluck('version')->all());

        // Public verification payload clearly distinguishes v1 (superseded -> points to current v3) vs v3 (valid)
        $verifyV1 = Stage2aCertificateVersioningService::publicVerificationPayload($v1->fresh());
        $this->assertSame('superseded', $verifyV1['status']);
        $this->assertSame($v2->number, $verifyV1['successorNumber']);
        $this->assertSame($v2->verification_token, $verifyV1['successorVerificationToken']);

        $verifyV3 = Stage2aCertificateVersioningService::publicVerificationPayload($v3->fresh());
        $this->assertSame('valid', $verifyV3['status']);
        $this->assertSame(3, $verifyV3['version']);

        // Revoking v3 leaves v1 & v2 Superseded cleanly
        $revokedV3 = Stage2aCertificateVersioningService::revoke($v3, $admin, 'Participant requested withdrawal of credential.');
        $this->assertSame(Stage2aCertificateStatus::Revoked, $revokedV3->status);
        $this->assertSame(Stage2aCertificateStatus::Superseded, $v1->fresh()->status);
        $this->assertSame(Stage2aCertificateStatus::Superseded, $v2->fresh()->status);

        $verifyRevoked = Stage2aCertificateVersioningService::publicVerificationPayload($revokedV3);
        $this->assertSame('revoked', $verifyRevoked['status']);

        // Cannot revoke an already-superseded historical certificate
        try {
            Stage2aCertificateVersioningService::revoke($v1->fresh(), $admin, 'Attempt historical revocation');
            $this->fail('Historical superseded cert must not be revoked.');
        } catch (BookingException $e) {
            $this->assertStringContainsString('already been superseded', $e->getMessage());
        }

        // Cannot bypass revocation via reissue or initial issuance
        try {
            Stage2aCertificateVersioningService::reissue($revokedV3, $admin, 'Try overriding revocation');
            $this->fail('Revoked certificate must not be bypassed via standard reissue.');
        } catch (BookingException $e) {
            $this->assertStringContainsString('revoked', $e->getMessage());
        }

        // Rollback migration MUST refuse once multi-version history exists
        $migration = require __DIR__.'/../2026_11_12_150101_stage2a_prepare_certificate_version_history.php';
        try {
            $migration->down();
            $this->fail('Migration down() must refuse rollback when version history exists.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('Cannot roll back', $e->getMessage());
        }

        // Audit logs recorded for issued, reissued, revoked
        $this->assertGreaterThanOrEqual(2, AuditLog::where('event', 'certificate.reissued')->count());
        $this->assertDatabaseHas('audit_logs', ['event' => 'certificate.revoked', 'subject_id' => $revokedV3->id]);
    }

    public function test_idempotent_retry_stale_dialog_rejection_and_authorization_guards(): void
    {
        $admin = $this->staff(StaffRole::TrainingAdministrator);
        $unauthorized = $this->staff(StaffRole::RegistrationStaff);
        $regPart = $this->createEligibleAttendee();
        $otherPart = $this->createEligibleAttendee();

        $v1 = Stage2aCertificateVersioningService::issueInitial($regPart, $admin);
        $otherV1 = Stage2aCertificateVersioningService::issueInitial($otherPart, $admin);

        // Unauthorized role rejected on both reissue and revoke
        try {
            Stage2aCertificateVersioningService::reissue($v1, $unauthorized, 'Unauthorized attempt');
            $this->fail('Unauthorized user must not reissue certificates.');
        } catch (AuthorizationException $e) {
            $this->assertNotEmpty($e->getMessage());
        }

        try {
            Stage2aCertificateVersioningService::revoke($v1, $unauthorized, 'Unauthorized revoke');
            $this->fail('Unauthorized user must not revoke certificates.');
        } catch (AuthorizationException $e) {
            $this->assertNotEmpty($e->getMessage());
        }

        // Blank/short reissue reason rejected
        try {
            Stage2aCertificateVersioningService::reissue($v1, $admin, 'fix');
            $this->fail('Short reason must fail validation.');
        } catch (BookingException $e) {
            $this->assertStringContainsString('at least 5 characters', $e->getMessage());
        }

        // Idempotent retry with same reissue_request_id returns v2 without creating v3
        $requestUuid = (string) Str::uuid();
        $first = Stage2aCertificateVersioningService::reissue($v1, $admin, 'Name spelling update requested.', $requestUuid, $v1->id);
        $second = Stage2aCertificateVersioningService::reissue($v1->fresh(), $admin, 'Name spelling update requested.', $requestUuid, $v1->id);

        $this->assertFalse($first['idempotent']);
        $this->assertTrue($second['idempotent']);
        $this->assertSame($first['current']->id, $second['current']->id);
        $this->assertCount(2, Stage2aCertificateVersioningService::historyForAttendee($regPart->id));

        // Same UUID cannot replay against another participant
        try {
            Stage2aCertificateVersioningService::reissue($otherV1, $admin, 'Cross-participant replay.', $requestUuid, $otherV1->id);
            $this->fail('Cross-participant reissue_request_id replay must fail.');
        } catch (BookingException $e) {
            $this->assertStringContainsString('different participant', $e->getMessage());
        }

        // Stale dialog expected_current_certificate_id conflict rejection
        try {
            Stage2aCertificateVersioningService::reissue($first['current'], $admin, 'Stale browser tab submit.', (string) Str::uuid(), $v1->id);
            $this->fail('Stale expected_current_certificate_id must be rejected.');
        } catch (BookingException $e) {
            $this->assertStringContainsString('Stale reissue conflict', $e->getMessage());
        }
    }

    public function test_database_and_model_constraints_block_self_links_branching_and_duplicate_current(): void
    {
        $admin = $this->staff(StaffRole::SuperAdministrator);
        $regPart = $this->createEligibleAttendee();
        $v1 = Stage2aCertificateVersioningService::issueInitial($regPart, $admin);
        $res = Stage2aCertificateVersioningService::reissue($v1, $admin, 'Create version 2 for invariant check');
        $v2 = $res['current'];

        // Model self-link rejection
        $this->expectException(BookingException::class);
        $v2->previous_certificate_id = $v2->id;
        $v2->save();
    }

    public function test_database_unique_constraints_enforce_single_current_and_linear_chain(): void
    {
        $admin = $this->staff(StaffRole::SuperAdministrator);
        $regPart = $this->createEligibleAttendee();
        $v1 = Stage2aCertificateVersioningService::issueInitial($regPart, $admin);

        // Generated column certificates_current_attendee_unique blocks second is_current=1 row for same participant
        try {
            DB::table('certificates')->insert([
                'registration_participant_id' => $regPart->id,
                'version' => 2,
                'is_current' => 1,
                'approved_by' => $admin->id,
                'number' => 'CERT-2026-999991',
                'verification_token' => (string) Str::uuid(),
                'status' => 'valid',
                'issued_at' => now(),
            ]);
            $this->fail('Database must prevent two active current certificates for the same participant.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('certificates_current_attendee_unique', $e->getMessage());
        }

        // Perform legitimate reissue v1 -> v2, then verify certificates_previous_certificate_id_unique blocks branching another row from v1
        Stage2aCertificateVersioningService::reissue($v1, $admin, 'Legitimate v2 issuance.');
        try {
            DB::table('certificates')->insert([
                'registration_participant_id' => $regPart->id,
                'version' => 3,
                'is_current' => 0,
                'approved_by' => $admin->id,
                'number' => 'CERT-2026-999992',
                'verification_token' => (string) Str::uuid(),
                'previous_certificate_id' => $v1->id,
                'status' => 'superseded',
                'issued_at' => now(),
            ]);
            $this->fail('Database must prevent branched chains pointing to the same previous_certificate_id.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('certificates_previous_certificate_id_unique', $e->getMessage());
        }
    }

    private function createEligibleAttendee(): RegistrationParticipant
    {
        $training = Training::factory()->create(['has_assessment' => false]);
        $session = TrainingSession::factory()->for($training)->create([
            'status' => SessionStatus::Completed,
            'starts_at' => now()->subDays(2),
            'ends_at' => now()->subDay(),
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
            'full_name' => 'Farah Nabila binti Azhar',
            'email' => 'farah.stage2a.'.bin2hex(random_bytes(4)).'@example.test',
            'phone' => '013-5550177',
            'id_number' => '960404-14-5678',
        ]);

        $regPart = RegistrationParticipant::create([
            'registration_id' => $registration->id,
            'participant_id' => $participant->id,
            'fee_cents' => 0,
        ]);

        AttendanceRecord::create([
            'training_session_id' => $session->id,
            'registration_participant_id' => $regPart->id,
            'recorded_by' => $user->id,
            'status' => AttendanceStatus::Present,
            'check_in_method' => 'manual',
            'recorded_at' => now()->subDay(),
        ]);

        return $regPart;
    }
}
