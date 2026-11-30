<?php

namespace Stage2aProposals;

use App\Exceptions\BookingException;
use App\Http\Controllers\CertificateVerificationController;
use App\Models\AuditLog;
use App\Models\RegistrationParticipant;
use App\Models\TrainingSession;
use App\Models\User;
use App\Services\CertificateEligibilityService;
use App\Services\CertificateNumberService;
use App\Services\CertificatePdfService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Isolated Stage 2A prototype for Certificate Versioning (AUD-007).
 *
 * Implements:
 * - Strict separation between Valid, Superseded, Revoked, and Expired states.
 * - Deadlock-safe lock ordering (TrainingSession -> RegistrationParticipant -> Certificates).
 * - Idempotent reissue_request_id handling and stale expected_certificate_id conflict rejection.
 * - Independent certificate number, verification token, snapshot, and non-destructive PDF paths.
 * - Mandatory Gate authorization on both reissue and revocation.
 */
class Stage2aCertificateVersioningService
{
    private const DISPOSABLE_DATABASES = [
        'company_training_stage2a_testing',
        'company_training_stage1_versioning_testing',
    ];

    public static function assertDisposableDatabase(): void
    {
        $db = DB::connection()->getDatabaseName();
        if (! in_array($db, self::DISPOSABLE_DATABASES, true)) {
            throw new BookingException("Refusing to execute Stage 2A versioning prototype against non-disposable database [{$db}].");
        }
        if (! Schema::hasColumn('certificates', 'is_current') || ! Schema::hasColumn('certificates', 'superseded_at')) {
            throw new BookingException('Stage 2A certificate versioning schema columns are not applied on this database.');
        }
    }

    /**
     * Resolve unambiguous current status for UI, PDFs, and public verification.
     *
     * @return 'valid'|'revoked'|'superseded'|'expired'
     */
    public static function effectiveStatus(Stage2aCertificate $certificate): string
    {
        $rawStatus = $certificate->getRawOriginal('status') ?: ($certificate->status?->value ?? 'valid');

        if ($rawStatus === Stage2aCertificateStatus::Revoked->value || $certificate->revoked_at !== null) {
            return 'revoked';
        }

        if ($rawStatus === Stage2aCertificateStatus::Superseded->value || ! (bool) $certificate->is_current || $certificate->superseded_at !== null) {
            return 'superseded';
        }

        if ($certificate->isExpired()) {
            return 'expired';
        }

        return 'valid';
    }

    public static function currentForAttendee(int $registrationParticipantId): ?Stage2aCertificate
    {
        return Stage2aCertificate::query()
            ->where('registration_participant_id', $registrationParticipantId)
            ->where('is_current', true)
            ->orderByDesc('version')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * @return Collection<int, Stage2aCertificate>
     */
    public static function historyForAttendee(int $registrationParticipantId): Collection
    {
        return Stage2aCertificate::query()
            ->where('registration_participant_id', $registrationParticipantId)
            ->orderByDesc('version')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Build public verification payload distinguishing Valid, Revoked, Superseded, and Expired
     * without exposing private assessment marks or NRIC/telephone details.
     *
     * @return array<string, mixed>
     */
    public static function publicVerificationPayload(Stage2aCertificate $certificate): array
    {
        $certificate->loadMissing(['training.category', 'session.venue', 'session.instructor', 'participant.company']);

        $status = self::effectiveStatus($certificate);
        $successor = null;
        if ($status === 'superseded' && $certificate->superseded_by_certificate_id) {
            $successor = Stage2aCertificate::query()->find($certificate->superseded_by_certificate_id);
        }
        $current = $status === 'superseded'
            ? self::currentForAttendee($certificate->registration_participant_id)
            : $certificate;

        $snapshot = $certificate->snapshot ?? [];
        $rawName = $snapshot['participant_name'] ?? $certificate->participant?->full_name ?? 'Participant';

        return [
            'certificate' => $certificate,
            'status' => $status,
            'version' => (int) ($certificate->version ?? 1),
            'is_current' => (bool) ($certificate->is_current ?? false),
            'maskedName' => CertificateVerificationController::maskFullName($rawName),
            'trainingTitle' => $snapshot['training_title'] ?? $certificate->training?->title ?? 'Training Program',
            'companyName' => $snapshot['company_name'] ?? $certificate->participant?->company?->name ?? null,
            'sessionDates' => $snapshot['session_dates'] ?? ($certificate->session ? sprintf('%s – %s', $certificate->session->starts_at->format('d M Y'), $certificate->session->ends_at->format('d M Y')) : null),
            'durationHours' => round(($snapshot['session_duration_minutes'] ?? $certificate->training?->duration_minutes ?? 0) / 60, 1),
            'issuedDate' => $certificate->issued_at?->format('d F Y'),
            'expiresDate' => $certificate->expires_at?->format('d F Y'),
            'revokedDate' => $certificate->revoked_at?->format('d F Y'),
            'revocationReason' => $certificate->revocation_reason,
            'supersededDate' => $certificate->superseded_at?->format('d F Y') ?? $certificate->reissued_at?->format('d F Y'),
            'reissueReason' => $successor?->reissue_reason ?? $certificate->reissue_reason,
            'successorNumber' => $successor?->number ?? $current?->number,
            'successorVerificationToken' => $successor?->verification_token ?? ($current && $current->id !== $certificate->id ? $current->verification_token : null),
            'signatoryName' => $snapshot['signatory_name'] ?? $certificate->training?->signatory_name ?? config('app.name'),
            'signatoryTitle' => $snapshot['signatory_title'] ?? $certificate->training?->signatory_title ?? 'Director of Certification',
            'instructorName' => $snapshot['instructor_name'] ?? $certificate->session?->instructor?->name ?? 'Lead Trainer',
        ];
    }

    /**
     * Issue initial certificate (version 1) while refusing implicit overwrite of any historical record.
     */
    public static function issueInitial(
        RegistrationParticipant $registrationParticipant,
        User $actor,
        bool $assessmentApprovedOverride = false
    ): Stage2aCertificate {
        self::assertDisposableDatabase();
        Gate::forUser($actor)->authorize('certificates.manage');

        return DB::transaction(function () use ($registrationParticipant, $actor, $assessmentApprovedOverride): Stage2aCertificate {
            $regPart = self::lockParticipantHierarchy($registrationParticipant->id);

            $existing = Stage2aCertificate::query()
                ->where('registration_participant_id', $regPart->id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($existing->isNotEmpty()) {
                throw new BookingException('A certificate already exists for this participant. Historical records cannot be overwritten by initial issuance; use authorized reissue instead.');
            }

            $training = $regPart->registration->session->training;
            if ((bool) $training->has_assessment && ! $assessmentApprovedOverride) {
                $evaluation = Stage2aAssessmentService::evaluateEligibility($regPart);
            } else {
                $evaluation = CertificateEligibilityService::evaluate($regPart, false);
            }

            if (! $evaluation['is_eligible']) {
                throw new BookingException('Participant is not eligible for certificate issuance: '.implode('; ', $evaluation['reasons']));
            }

            $record = Stage2aAssessmentService::syncCompletionRecord($regPart, $actor);

            $session = $regPart->registration->session;
            $participant = $regPart->participant;
            $validityMonths = $training->certificate_validity_months;
            $issuedAt = now();

            $certificate = new Stage2aCertificate;
            $certificate->registration_participant_id = $regPart->id;
            $certificate->version = 1;
            $certificate->is_current = true;
            $certificate->training_completion_record_id = $record->id;
            $certificate->training_session_id = $session->id;
            $certificate->training_id = $training->id;
            $certificate->participant_id = $participant->id;
            $certificate->approved_by = $actor->id;
            $certificate->number = CertificateNumberService::generateNextNumber();
            $certificate->verification_token = (string) Str::uuid();
            $certificate->status = Stage2aCertificateStatus::Valid;
            $certificate->issued_at = $issuedAt;
            $certificate->expires_at = $validityMonths ? $issuedAt->copy()->addMonths((int) $validityMonths) : null;
            $certificate->snapshot = self::buildSnapshot($participant, $training, $session);
            $certificate->save();

            self::generateIndependentPdfOrRollback($certificate);

            AuditLog::create([
                'user_id' => $actor->id,
                'event' => 'certificate.issued',
                'subject_type' => Stage2aCertificate::class,
                'subject_id' => $certificate->id,
                'metadata' => [
                    'number' => $certificate->number,
                    'version' => 1,
                    'registration_participant_id' => $regPart->id,
                ],
            ]);

            return $certificate->fresh();
        });
    }

    /**
     * Authorize and atomically supersede an active certificate with a new immutable version.
     *
     * @return array{previous: Stage2aCertificate, current: Stage2aCertificate, idempotent: bool}
     */
    public static function reissue(
        Stage2aCertificate $targetCertificate,
        User $actor,
        string $reason,
        ?string $reissueRequestId = null,
        ?int $expectedCurrentCertificateId = null,
        ?callable $eligibilityEvaluator = null
    ): array {
        self::assertDisposableDatabase();
        Gate::forUser($actor)->authorize('certificates.manage');

        $cleanReason = trim($reason);
        if (mb_strlen($cleanReason) < 5) {
            throw new BookingException('A descriptive reissue reason of at least 5 characters is required.');
        }

        $requestId = $reissueRequestId !== null && trim($reissueRequestId) !== '' ? trim($reissueRequestId) : (string) Str::uuid();
        if (! Str::isUuid($requestId)) {
            throw new BookingException('The reissue_request_id must be a valid UUID.');
        }

        $newPdfPath = null;

        try {
            return DB::transaction(function () use (
                $targetCertificate,
                $actor,
                $cleanReason,
                $requestId,
                $expectedCurrentCertificateId,
                $eligibilityEvaluator,
                &$newPdfPath
            ): array {
                $regPart = self::lockParticipantHierarchy($targetCertificate->registration_participant_id);

                $idempotentMatch = Stage2aCertificate::query()
                    ->where('reissue_request_id', $requestId)
                    ->lockForUpdate()
                    ->first();

                if ($idempotentMatch) {
                    if ((int) $idempotentMatch->registration_participant_id !== (int) $regPart->id) {
                        throw new BookingException('The supplied reissue request ID is already bound to a different participant.');
                    }

                    $previous = Stage2aCertificate::query()->find($idempotentMatch->previous_certificate_id);

                    return [
                        'previous' => $previous ?? $targetCertificate->fresh(),
                        'current' => $idempotentMatch,
                        'idempotent' => true,
                    ];
                }

                $history = Stage2aCertificate::query()
                    ->where('registration_participant_id', $regPart->id)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                /** @var Stage2aCertificate|null $current */
                $current = $history->first(fn (Stage2aCertificate $c): bool => (bool) $c->is_current);
                if (! $current) {
                    throw new BookingException('No active current certificate exists to supersede.');
                }

                if ((int) $current->id !== (int) $targetCertificate->id) {
                    throw new BookingException('The target certificate is no longer the current version.');
                }

                if ($expectedCurrentCertificateId !== null && (int) $current->id !== $expectedCurrentCertificateId) {
                    throw new BookingException('Stale reissue conflict: the current certificate changed before this request completed.');
                }

                if (self::effectiveStatus($current) === 'revoked') {
                    throw new BookingException('A revoked certificate cannot be reissued through standard reissue while revoked.');
                }

                $evaluation = $eligibilityEvaluator
                    ? $eligibilityEvaluator($regPart)
                    : Stage2aAssessmentService::evaluateEligibility($regPart, true);

                if (! $evaluation['is_eligible']) {
                    throw new BookingException('Participant is no longer eligible for certificate reissue: '.implode('; ', $evaluation['reasons']));
                }

                $now = now();
                $nextVersion = ((int) $history->max('version')) + 1;
                $training = $regPart->registration->session->training;
                $session = $regPart->registration->session;
                $participant = $regPart->participant;
                $record = Stage2aAssessmentService::syncCompletionRecord($regPart, $actor);

                // Release the single-active-row generated column slot inside the locked transaction cleanly
                // WITHOUT altering revocation fields or overwriting previous PDF/snapshot.
                DB::table('certificates')
                    ->where('id', $current->id)
                    ->update([
                        'status' => Stage2aCertificateStatus::Superseded->value,
                        'is_current' => false,
                        'superseded_at' => $now,
                        'superseded_by' => $actor->id,
                        'updated_at' => $now,
                    ]);

                $validityMonths = $training->certificate_validity_months;

                $successor = new Stage2aCertificate;
                $successor->registration_participant_id = $regPart->id;
                $successor->version = $nextVersion;
                $successor->is_current = true;
                $successor->training_completion_record_id = $record->id;
                $successor->training_session_id = $session->id;
                $successor->training_id = $training->id;
                $successor->participant_id = $participant->id;
                $successor->approved_by = $actor->id;
                $successor->number = CertificateNumberService::generateNextNumber();
                $successor->verification_token = (string) Str::uuid();
                $successor->status = Stage2aCertificateStatus::Valid;
                $successor->issued_at = $now;
                $successor->expires_at = $validityMonths ? $now->copy()->addMonths((int) $validityMonths) : null;
                $successor->previous_certificate_id = $current->id;
                $successor->reissue_reason = $cleanReason;
                $successor->reissued_by = $actor->id;
                $successor->reissued_at = $now;
                $successor->reissue_request_id = $requestId;
                $successor->snapshot = self::buildSnapshot($participant, $training, $session);
                $successor->save();

                DB::table('certificates')
                    ->where('id', $current->id)
                    ->update([
                        'superseded_by_certificate_id' => $successor->id,
                    ]);

                $newPdfPath = self::generateIndependentPdfOrRollback($successor, $current->file_path);

                AuditLog::create([
                    'user_id' => $actor->id,
                    'event' => 'certificate.reissued',
                    'subject_type' => Stage2aCertificate::class,
                    'subject_id' => $successor->id,
                    'metadata' => [
                        'previous_certificate_id' => $current->id,
                        'previous_certificate_number' => $current->number,
                        'previous_version' => (int) ($current->version ?? 1),
                        'new_certificate_id' => $successor->id,
                        'new_certificate_number' => $successor->number,
                        'new_version' => $nextVersion,
                        'reason' => $cleanReason,
                        'reissue_request_id' => $requestId,
                    ],
                ]);

                return [
                    'previous' => $current->fresh(),
                    'current' => $successor->fresh(),
                    'idempotent' => false,
                ];
            });
        } catch (\Throwable $e) {
            if ($newPdfPath !== null && Storage::disk('local')->exists($newPdfPath)) {
                Storage::disk('local')->delete($newPdfPath);
            }
            throw $e;
        }
    }

    /**
     * Authorize and revoke the active current certificate without deleting prior history.
     */
    public static function revoke(Stage2aCertificate $certificate, User $actor, string $reason): Stage2aCertificate
    {
        self::assertDisposableDatabase();
        Gate::forUser($actor)->authorize('certificates.manage');

        $cleanReason = trim($reason);
        if (mb_strlen($cleanReason) < 5) {
            throw new BookingException('A revocation reason of at least 5 characters is required.');
        }

        return DB::transaction(function () use ($certificate, $actor, $cleanReason): Stage2aCertificate {
            self::lockParticipantHierarchy($certificate->registration_participant_id);

            $locked = Stage2aCertificate::query()->whereKey($certificate->id)->lockForUpdate()->firstOrFail();
            $status = self::effectiveStatus($locked);

            if ($status === 'superseded') {
                throw new BookingException('Cannot revoke a historical certificate that has already been superseded.');
            }
            if ($status === 'revoked') {
                throw new BookingException('Certificate is already revoked.');
            }

            $locked->status = Stage2aCertificateStatus::Revoked;
            $locked->revoked_at = now();
            $locked->revoked_by = $actor->id;
            $locked->revocation_reason = $cleanReason;
            $locked->save();

            AuditLog::create([
                'user_id' => $actor->id,
                'event' => 'certificate.revoked',
                'subject_type' => Stage2aCertificate::class,
                'subject_id' => $locked->id,
                'metadata' => [
                    'number' => $locked->number,
                    'version' => (int) ($locked->version ?? 1),
                    'reason' => $cleanReason,
                ],
            ]);

            return $locked->fresh();
        });
    }

    private static function lockParticipantHierarchy(int $registrationParticipantId): RegistrationParticipant
    {
        $sessionId = DB::table('registration_participants as rp')
            ->join('registrations as r', 'r.id', '=', 'rp.registration_id')
            ->where('rp.id', $registrationParticipantId)
            ->value('r.training_session_id');

        if ($sessionId) {
            TrainingSession::query()->whereKey($sessionId)->lockForUpdate()->first();
        }

        return RegistrationParticipant::query()
            ->whereKey($registrationParticipantId)
            ->with(['registration.session.training', 'registration.session.instructor', 'participant.company'])
            ->lockForUpdate()
            ->firstOrFail();
    }

    /**
     * @return array<string, mixed>
     */
    private static function buildSnapshot(mixed $participant, mixed $training, mixed $session): array
    {
        return [
            'participant_name' => $participant->full_name,
            'participant_id_number' => $participant->id_number,
            'participant_email' => $participant->email,
            'company_name' => $participant->company?->name,
            'training_title' => $training->title,
            'training_id' => $training->id,
            'session_dates' => sprintf('%s to %s', $session->starts_at->format('d M Y'), $session->ends_at->format('d M Y')),
            'session_duration_minutes' => $training->duration_minutes ?? 480,
            'signatory_name' => $training->signatory_name ?? config('app.name'),
            'signatory_title' => $training->signatory_title ?? 'Director of Certification',
            'certificate_heading' => $training->certificate_heading ?? 'CERTIFICATE OF COMPLETION',
            'instructor_name' => $session->instructor?->name ?? 'Lead Trainer',
            'instructor_title' => $session->instructor?->title ?? 'Course Instructor',
        ];
    }

    private static function generateIndependentPdfOrRollback(Stage2aCertificate $certificate, ?string $protectedPreviousPath = null): string
    {
        $expectedPath = "certificates/{$certificate->number}.pdf";
        if ($protectedPreviousPath !== null && $expectedPath === $protectedPreviousPath) {
            throw new BookingException('Refusing to overwrite the superseded certificate PDF file path.');
        }

        $pdfData = CertificatePdfService::generatePdf($certificate);
        Storage::disk('local')->put($expectedPath, $pdfData);

        $certificate->updateQuietly(['file_path' => $expectedPath]);

        return $expectedPath;
    }
}
