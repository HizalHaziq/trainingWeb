<?php

namespace Stage2aProposals;

use App\Enums\AttendanceStatus;
use App\Enums\RegistrationStatus;
use App\Enums\SessionStatus;
use App\Enums\TrainingCompletionStatus;
use App\Exceptions\BookingException;
use App\Models\AuditLog;
use App\Models\Certificate;
use App\Models\RegistrationParticipant;
use App\Models\Training;
use App\Models\TrainingCompletionRecord;
use App\Models\TrainingSession;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;

/**
 * Isolated Approval F1 / Stage 2A Assessment Workflow Service (AUD-005).
 *
 * Enforces Provisional Assessment Policy (F1.1–F1.10) exclusively inside the
 * disposable Stage 2A database:
 * - F1.1: Restricted strictly to certificates.manage (SuperAdministrator, TrainingAdministrator).
 * - F1.2: Unconditional Option A two-person approval (entered_by !== actor_id, zero self-approval bypass).
 * - F1.3: Numeric percentage 0.00–100.00 (max 2 decimals); draft/submitted scores never auto-approve.
 * - F1.4: Explicit passing_score threshold required (eliminates silent 60.00% fallback).
 * - F1.5: Explicit lifecycle states (draft, submitted, approved, rejected) separated from TrainingCompletionStatus;
 *         approving a failing score never marks assessment_passed = true.
 * - F1.6: Approval requires finalized qualifying attendance using active rule (Present=100%, Partial=50%, else 0%).
 * - F1.7: Single original assessment attempt only (reassessment attempts explicitly blocked).
 * - F1.8: Audited approved-score amendment with written reason (>= 5 chars), prior/new values,
 *         immutable AuditLog, and full approval reset requiring second-person re-approval.
 * - F1.9/F1.10: Non-assessment completion preservation, immutable AuditLog history, zero raw score public leakage.
 */
class Stage2aAssessmentService
{
    public const STATUS_NOT_REQUIRED = 'not_required';

    public const STATUS_PENDING = 'pending';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_SUBMITTED = 'submitted';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    private const DISPOSABLE_DATABASES = [
        'company_training_stage2a_testing',
    ];

    public static function assertDisposableDatabase(): void
    {
        $db = DB::connection()->getDatabaseName();
        if (! in_array($db, self::DISPOSABLE_DATABASES, true)) {
            throw new BookingException("Refusing to execute isolated F1 assessment service against non-disposable database [{$db}].");
        }
        if (! Schema::hasColumn('training_completion_records', 'assessment_status')) {
            throw new BookingException('Stage 2A / F1 assessment workflow columns are not applied on this database.');
        }
    }

    /**
     * Calculate attendance percentage strictly using the active application rule (F1.6).
     * Note: AttendanceStatus::Late does not exist in active enum; only Present (100%) and Partial (50%) count.
     */
    public static function calculateAttendancePercentage(
        RegistrationParticipant $regPart,
        ?TrainingCompletionRecord $completion = null
    ): float {
        if ($completion && $completion->is_locked) {
            return (float) $completion->attendance_percentage;
        }

        $attendance = $regPart->attendance;
        if (! $attendance) {
            return 0.00;
        }

        return match ($attendance->status) {
            AttendanceStatus::Present => 100.00,
            AttendanceStatus::Partial => 50.00,
            default => 0.00,
        };
    }

    /**
     * Determine whether session conclusion & attendance finalization prerequisites are met.
     */
    public static function isAttendanceFinalizedForSession(TrainingSession $session): bool
    {
        $sessionStatusValue = $session->status instanceof \BackedEnum
            ? $session->status->value
            : (string) $session->status;

        $sessionEndedAndClosed = $session->ends_at !== null
            && $session->ends_at->isPast()
            && (
                in_array($sessionStatusValue, [SessionStatus::Completed->value, SessionStatus::Closed->value], true)
                || $session->completion_finalized_at !== null
            );

        if (! $sessionEndedAndClosed) {
            return false;
        }

        return $session->isAttendanceLocked() || $session->completion_finalized_at !== null;
    }

    /**
     * Evaluate certificate eligibility with strict Provisional F1 Policy enforcement.
     *
     * @return array<string, mixed>
     */
    public static function evaluateEligibility(RegistrationParticipant $regPart, bool $allowReissue = false): array
    {
        $regPart->loadMissing([
            'registration.session.training',
            'attendance',
            'completionRecord',
            'evaluation',
            'certificate',
        ]);

        $registration = $regPart->registration;
        $session = $registration->session;
        $training = $session->training;
        $completion = $regPart->completionRecord;

        $reasons = [];

        // 1. Attendance (retains active rule: Present => 100%, Partial => 50%, others => 0%)
        $minAttendance = (float) ($training->min_attendance_percentage ?? 80.00);
        $attendancePct = self::calculateAttendancePercentage($regPart, $completion);
        $attendancePassed = $attendancePct >= $minAttendance;
        if ($completion && $completion->status === TrainingCompletionStatus::Exempted) {
            $attendancePassed = true;
        }
        if (! $attendancePassed) {
            $reasons[] = sprintf('Attendance %.0f%% is below minimum required %.0f%%.', $attendancePct, $minAttendance);
        }

        // 2. Session conclusion & finalized attendance
        $sessionStatusValue = $session->status instanceof \BackedEnum
            ? $session->status->value
            : (string) $session->status;
        $sessionCompleted = $session->ends_at !== null
            && $session->ends_at->isPast()
            && (
                in_array($sessionStatusValue, [SessionStatus::Completed->value, SessionStatus::Closed->value], true)
                || $session->completion_finalized_at !== null
            );
        if (! $sessionCompleted) {
            $reasons[] = 'Training session has not been concluded and marked completed.';
        }

        // 3. Assessment (F1.3, F1.4, F1.5: no silent 60% fallback; approved passing score required)
        $hasAssessment = (bool) ($training->has_assessment ?? false);
        $passingScore = $training->passing_score !== null ? (float) $training->passing_score : null;
        $assessmentScore = $completion?->assessment_score !== null ? (float) $completion->assessment_score : null;
        $assessmentStatus = $completion?->getAttribute('assessment_status')
            ?? ($hasAssessment ? self::STATUS_PENDING : self::STATUS_NOT_REQUIRED);
        $assessmentAttempt = (int) ($completion?->getAttribute('assessment_attempt') ?? 0);
        $assessmentPassed = true;

        if ($hasAssessment) {
            if ($passingScore === null) {
                $assessmentPassed = false;
                $reasons[] = 'Passing score threshold has not been configured for this assessment-required training (silent 60% fallback is disabled).';
            } elseif ($completion && $completion->status === TrainingCompletionStatus::Exempted) {
                $assessmentPassed = true;
            } elseif (
                $completion
                && $assessmentStatus === self::STATUS_APPROVED
                && (bool) $completion->assessment_passed
                && $completion->getAttribute('assessment_approved_by') !== null
                && $completion->getAttribute('assessment_approved_at') !== null
                && $assessmentScore !== null
                && $assessmentScore >= $passingScore
            ) {
                $assessmentPassed = true;
            } else {
                $assessmentPassed = false;
                if ($assessmentScore === null) {
                    $reasons[] = sprintf('Assessment score is pending entry (Required passing score: %.2f%%).', $passingScore);
                } elseif ($assessmentStatus === self::STATUS_DRAFT) {
                    $reasons[] = sprintf('Assessment score (%.2f%%) is still in Draft and has not been submitted for approval.', $assessmentScore);
                } elseif ($assessmentStatus === self::STATUS_SUBMITTED) {
                    $reasons[] = sprintf('Assessment score (%.2f%%) is submitted and awaiting second-person approval.', $assessmentScore);
                } elseif ($assessmentStatus === self::STATUS_REJECTED) {
                    $reasons[] = sprintf('Assessment score (%.2f%%) was rejected/returned for correction and must be resubmitted and approved.', $assessmentScore);
                } elseif ($assessmentStatus !== self::STATUS_APPROVED) {
                    $reasons[] = sprintf('Assessment result (%.2f%%, status: %s) has not been approved.', $assessmentScore, $assessmentStatus);
                } else {
                    $reasons[] = sprintf('Approved assessment score %.2f%% is below required passing score %.2f%%.', $assessmentScore, $passingScore);
                }
            }
        }

        // 4. Registration confirmation
        $registrationConfirmed = in_array($registration->status, [
            RegistrationStatus::Confirmed,
            RegistrationStatus::Completed,
        ], true);
        if (! $registrationConfirmed) {
            $reasons[] = 'Registration status is not confirmed.';
        }

        // 5. Financial clearance
        $sponsorshipValue = $registration->sponsorship instanceof \BackedEnum
            ? $registration->sponsorship->value
            : (string) $registration->sponsorship;
        $financialCleared = ($completion && $completion->financial_cleared)
            || $regPart->fee_cents === 0
            || $registrationConfirmed;
        if ($sponsorshipValue === 'company' && $registration->total_cents > 0 && ! ($completion && $completion->financial_cleared)) {
            $hasSuccessPayment = $registration->payments()->where('status', 'succeeded')->exists();
            $hasManualException = $completion && $completion->clearance_type === 'manual_exception';
            $financialCleared = $hasSuccessPayment || $hasManualException;
        }
        if (! $financialCleared) {
            $reasons[] = 'Payment has not been fully settled or cleared.';
        }

        // 6. Course evaluation gate (when required by session)
        $evalRequired = (bool) ($session->evaluation_required ?? false);
        $evalSubmitted = $regPart->evaluation?->submitted_at !== null;
        $evaluationPassed = ! $evalRequired || $evalSubmitted;
        if (! $evaluationPassed) {
            $reasons[] = 'Required course feedback evaluation has not been submitted.';
        }

        // 7. Existing certificate gate (single certificate / no implicit overwrite under F1)
        $hasActiveCertificate = Certificate::query()
            ->where('registration_participant_id', $regPart->id)
            ->where('status', '!=', 'revoked')
            ->where(function ($query): void {
                if (Schema::hasColumn('certificates', 'is_current')) {
                    $query->where('is_current', true)->orWhereNull('is_current');
                }
            })
            ->exists();
        if ($hasActiveCertificate && ! $allowReissue) {
            $reasons[] = 'Certificate already exists; duplicate issuance/reissue requires approved versioning policy (F2).';
        }

        // 8. Administrative completion status gate
        $adminStatusBlocked = $completion !== null && in_array($completion->status, [
            TrainingCompletionStatus::AwaitingReview,
            TrainingCompletionStatus::NotCompleted,
            TrainingCompletionStatus::FailedAssessment,
        ], true);
        if ($adminStatusBlocked) {
            $statusLabel = ucwords(str_replace('_', ' ', $completion->status->value));
            $reasons[] = "Completion status '{$statusLabel}' does not qualify for certification.";
        }

        $isEligible = $attendancePassed
            && $sessionCompleted
            && $assessmentPassed
            && $registrationConfirmed
            && $financialCleared
            && $evaluationPassed
            && ! $adminStatusBlocked
            && (! $hasActiveCertificate || $allowReissue);

        return [
            'is_eligible' => $isEligible,
            'reasons' => $reasons,
            'attendance_percentage' => $attendancePct,
            'attendance_finalized' => self::isAttendanceFinalizedForSession($session) && ($regPart->attendance !== null || ($completion?->is_locked ?? false)),
            'assessment_score' => $assessmentScore,
            'assessment_passed' => $assessmentPassed,
            'assessment_status' => $assessmentStatus,
            'assessment_attempt' => $assessmentAttempt,
            'financial_cleared' => $financialCleared,
            'evaluation_submitted' => $evaluationPassed,
            'already_issued' => $hasActiveCertificate,
        ];
    }

    /**
     * Record an assessment score in either 'draft' (saveDraftScore) or 'submit' (submitForApproval) mode,
     * or amend an approved score when explicit amendment options are provided.
     *
     * @param  array<string, mixed>  $options
     */
    public static function recordScore(
        RegistrationParticipant $regPart,
        mixed $rawScore,
        User $actor,
        array $options = []
    ): TrainingCompletionRecord {
        self::assertNoReassessmentAttempt($options);

        if ((bool) ($options['is_amendment'] ?? false)) {
            $reason = trim((string) ($options['reason'] ?? $options['notes'] ?? ''));

            return self::amendApprovedScore($regPart, $rawScore, $actor, $reason, $options);
        }

        if (($options['mode'] ?? 'submit') === self::STATUS_DRAFT) {
            return self::saveDraftScore($regPart, $rawScore, $actor, $options);
        }

        return self::submitForApproval($regPart, $actor, $rawScore, $options);
    }

    /**
     * Save or update a score in Draft status (does not submit or approve).
     *
     * @param  array<string, mixed>  $options
     */
    public static function saveDraftScore(
        RegistrationParticipant $regPart,
        mixed $rawScore,
        User $actor,
        array $options = []
    ): TrainingCompletionRecord {
        self::assertDisposableDatabase();
        Gate::forUser($actor)->authorize('certificates.manage');
        self::assertNoReassessmentAttempt($options);

        $normalizedScore = self::validateAndNormalizeScore($rawScore);
        $notes = trim((string) ($options['notes'] ?? ''));

        return DB::transaction(function () use ($regPart, $normalizedScore, $actor, $notes): TrainingCompletionRecord {
            $lockedPart = self::lockParticipantHierarchy($regPart->id);
            [$session, $training, $record] = self::prepareEditableAssessmentRecord($lockedPart);

            $currentStatus = (string) ($record->getAttribute('assessment_status') ?? self::STATUS_PENDING);
            if ($currentStatus === self::STATUS_APPROVED) {
                throw new BookingException('Approved assessment scores cannot be overwritten silently; use the authorized amendment workflow with a written reason.');
            }

            $previousScore = $record->assessment_score !== null ? (float) $record->assessment_score : null;
            $previousAttempt = (int) ($record->getAttribute('assessment_attempt') ?? 0);
            if ($previousAttempt > 1) {
                throw new BookingException('Additional assessment attempts are blocked under provisional F1 policy.');
            }

            $record->assessment_score = number_format($normalizedScore, 2, '.', '');
            $record->assessment_passed = false;
            $record->is_eligible_for_certificate = false;
            $record->assessment_status = self::STATUS_DRAFT;
            $record->assessment_attempt = 1;
            $record->assessment_entered_by = $actor->id;
            $record->assessment_entered_at = now();
            $record->assessment_approved_by = null;
            $record->assessment_approved_at = null;
            if (! $record->exists || in_array($record->status, [
                TrainingCompletionStatus::NotStarted,
                TrainingCompletionStatus::FailedAssessment,
                TrainingCompletionStatus::AwaitingReview,
            ], true)) {
                $record->status = TrainingCompletionStatus::InProgress;
            }
            if ($notes !== '') {
                $record->eligibility_notes = $notes;
            }
            $record->save();

            AuditLog::create([
                'user_id' => $actor->id,
                'event' => $previousScore !== null ? 'assessment.draft_updated' : 'assessment.draft_saved',
                'subject_type' => TrainingCompletionRecord::class,
                'subject_id' => $record->id,
                'metadata' => [
                    'registration_participant_id' => $lockedPart->id,
                    'attempt' => 1,
                    'previous_score' => $previousScore,
                    'new_score' => $normalizedScore,
                    'previous_status' => $currentStatus,
                    'new_status' => self::STATUS_DRAFT,
                    'passing_score' => (float) $training->passing_score,
                    'notes' => $notes !== '' ? $notes : null,
                ],
            ]);

            return $record->fresh();
        });
    }

    /**
     * Submit an existing draft/rejected score or save+submit a score for second-person approval.
     *
     * @param  array<string, mixed>  $options
     */
    public static function submitForApproval(
        RegistrationParticipant $regPart,
        User $actor,
        mixed $rawScore = null,
        array $options = []
    ): TrainingCompletionRecord {
        self::assertDisposableDatabase();
        Gate::forUser($actor)->authorize('certificates.manage');
        self::assertNoReassessmentAttempt($options);

        $normalizedScore = $rawScore !== null && $rawScore !== '' ? self::validateAndNormalizeScore($rawScore) : null;
        $notes = trim((string) ($options['notes'] ?? ''));

        return DB::transaction(function () use ($regPart, $actor, $normalizedScore, $notes): TrainingCompletionRecord {
            $lockedPart = self::lockParticipantHierarchy($regPart->id);
            [$session, $training, $record] = self::prepareEditableAssessmentRecord($lockedPart);

            $currentStatus = (string) ($record->getAttribute('assessment_status') ?? self::STATUS_PENDING);
            if ($currentStatus === self::STATUS_APPROVED) {
                throw new BookingException('Approved assessment scores cannot be resubmitted directly; use the authorized amendment workflow with a written reason.');
            }

            $previousScore = $record->assessment_score !== null ? (float) $record->assessment_score : null;
            $effectiveScore = $normalizedScore ?? $previousScore;
            if ($effectiveScore === null) {
                throw new BookingException('Cannot submit assessment for approval before a valid numeric score (0.00–100.00) is entered.');
            }

            $previousAttempt = (int) ($record->getAttribute('assessment_attempt') ?? 0);
            if ($previousAttempt > 1) {
                throw new BookingException('Additional assessment attempts are blocked under provisional F1 policy.');
            }

            $record->assessment_score = number_format($effectiveScore, 2, '.', '');
            $record->assessment_passed = false;
            $record->is_eligible_for_certificate = false;
            $record->assessment_status = self::STATUS_SUBMITTED;
            $record->assessment_attempt = 1;
            $record->assessment_entered_by = $actor->id;
            $record->assessment_entered_at = now();
            $record->assessment_approved_by = null;
            $record->assessment_approved_at = null;
            $record->status = TrainingCompletionStatus::AwaitingReview;
            if ($notes !== '') {
                $record->eligibility_notes = $notes;
            }
            $record->save();

            AuditLog::create([
                'user_id' => $actor->id,
                'event' => 'assessment.submitted',
                'subject_type' => TrainingCompletionRecord::class,
                'subject_id' => $record->id,
                'metadata' => [
                    'registration_participant_id' => $lockedPart->id,
                    'attempt' => 1,
                    'previous_score' => $previousScore,
                    'new_score' => $effectiveScore,
                    'previous_status' => $currentStatus,
                    'new_status' => self::STATUS_SUBMITTED,
                    'passing_score' => (float) $training->passing_score,
                    'notes' => $notes !== '' ? $notes : null,
                ],
            ]);

            return $record->fresh();
        });
    }

    /**
     * Review and finalize (Approve) a submitted assessment result under Option A two-person control
     * and finalized qualifying attendance prerequisites.
     *
     * @param  array<string, mixed>  $options
     */
    public static function approveAssessment(
        RegistrationParticipant $regPart,
        User $actor,
        array $options = []
    ): TrainingCompletionRecord {
        self::assertDisposableDatabase();
        Gate::forUser($actor)->authorize('certificates.manage');

        $notes = trim((string) ($options['notes'] ?? ''));

        return DB::transaction(function () use ($regPart, $actor, $notes): TrainingCompletionRecord {
            $lockedPart = self::lockParticipantHierarchy($regPart->id);
            $session = $lockedPart->registration->session;
            $training = $session->training;

            if (! (bool) $training->has_assessment) {
                throw new BookingException('This training does not require an assessment.');
            }

            if ($training->passing_score === null) {
                throw new BookingException('Passing score policy has not been configured for this training (silent 60% fallback is disabled).');
            }

            $record = TrainingCompletionRecord::query()
                ->where('registration_participant_id', $lockedPart->id)
                ->lockForUpdate()
                ->first();

            if (! $record || $record->assessment_score === null) {
                throw new BookingException('Cannot approve assessment before a score has been recorded.');
            }

            if ($record->is_locked) {
                throw new BookingException('Completion record is locked.');
            }

            self::assertNoIssuedActiveCertificate($lockedPart->id);

            $currentStatus = (string) ($record->getAttribute('assessment_status') ?? self::STATUS_PENDING);
            if ($currentStatus !== self::STATUS_SUBMITTED) {
                throw new BookingException("Only submitted assessments can be approved (current assessment status: {$currentStatus}).");
            }

            $submittedBy = (int) ($record->getAttribute('assessment_entered_by') ?? 0);
            if ($submittedBy <= 0) {
                throw new BookingException('Assessment submitter identity is missing; cannot approve.');
            }
            // Option A (F1.2): unconditional two-person approval — cannot approve own entry regardless of caller options.
            if ($submittedBy === (int) $actor->id) {
                throw new BookingException('Two-person approval policy (Option A) prohibits the score submitter from approving their own entry.');
            }

            // F1.6: require finalized qualifying attendance matching active application rules before approval.
            self::assertAttendanceFinalizedForApproval($lockedPart, $record);

            $passingScore = (float) $training->passing_score;
            $score = (float) $record->assessment_score;
            $passed = $score >= $passingScore;

            $record->assessment_passed = $passed;
            $record->assessment_status = self::STATUS_APPROVED;
            $record->assessment_approved_by = $actor->id;
            $record->assessment_approved_at = now();
            $record->status = $passed
                ? TrainingCompletionStatus::InProgress
                : TrainingCompletionStatus::FailedAssessment;
            if ($notes !== '') {
                $record->eligibility_notes = $notes;
            }
            $record->save();

            $synced = self::syncCompletionRecord($lockedPart, $actor);

            AuditLog::create([
                'user_id' => $actor->id,
                'event' => $passed ? 'assessment.approved' : 'assessment.failed_verified',
                'subject_type' => TrainingCompletionRecord::class,
                'subject_id' => $synced->id,
                'metadata' => [
                    'registration_participant_id' => $lockedPart->id,
                    'attempt' => (int) $synced->getAttribute('assessment_attempt'),
                    'score' => $score,
                    'passing_score' => $passingScore,
                    'passed' => $passed,
                    'assessment_status' => self::STATUS_APPROVED,
                    'submitted_by' => $submittedBy,
                    'approved_by' => $actor->id,
                    'is_eligible_for_certificate' => (bool) $synced->is_eligible_for_certificate,
                    'notes' => $notes !== '' ? $notes : null,
                ],
            ]);

            return $synced->fresh();
        });
    }

    /**
     * Reject / return a submitted assessment back for correction by a different authorized reviewer (F1.2, F1.5).
     */
    public static function rejectAssessment(
        RegistrationParticipant $regPart,
        User $actor,
        string $reason
    ): TrainingCompletionRecord {
        self::assertDisposableDatabase();
        Gate::forUser($actor)->authorize('certificates.manage');

        $cleanReason = self::validateWrittenReason($reason, 'returning a submitted assessment for correction');

        return DB::transaction(function () use ($regPart, $actor, $cleanReason): TrainingCompletionRecord {
            $lockedPart = self::lockParticipantHierarchy($regPart->id);
            $training = $lockedPart->registration->session->training;

            if (! (bool) $training->has_assessment) {
                throw new BookingException('This training does not require an assessment.');
            }

            $record = TrainingCompletionRecord::query()
                ->where('registration_participant_id', $lockedPart->id)
                ->lockForUpdate()
                ->first();

            if (! $record || $record->assessment_score === null) {
                throw new BookingException('Cannot reject assessment before a score has been submitted.');
            }

            if ($record->is_locked) {
                throw new BookingException('Completion record is locked.');
            }

            $currentStatus = (string) ($record->getAttribute('assessment_status') ?? self::STATUS_PENDING);
            if ($currentStatus !== self::STATUS_SUBMITTED) {
                throw new BookingException("Only submitted assessments can be rejected/returned (current assessment status: {$currentStatus}).");
            }

            $submittedBy = (int) ($record->getAttribute('assessment_entered_by') ?? 0);
            if ($submittedBy === (int) $actor->id) {
                throw new BookingException('Two-person review policy requires a different administrator to review and return this submission.');
            }

            $record->assessment_status = self::STATUS_REJECTED;
            $record->assessment_passed = false;
            $record->is_eligible_for_certificate = false;
            $record->assessment_approved_by = null;
            $record->assessment_approved_at = null;
            $record->status = TrainingCompletionStatus::InProgress;
            $record->eligibility_notes = $cleanReason;
            $record->save();

            AuditLog::create([
                'user_id' => $actor->id,
                'event' => 'assessment.rejected',
                'subject_type' => TrainingCompletionRecord::class,
                'subject_id' => $record->id,
                'metadata' => [
                    'registration_participant_id' => $lockedPart->id,
                    'attempt' => (int) $record->getAttribute('assessment_attempt'),
                    'score' => (float) $record->assessment_score,
                    'submitted_by' => $submittedBy,
                    'rejected_by' => $actor->id,
                    'reason' => $cleanReason,
                ],
            ]);

            return $record->fresh();
        });
    }

    /**
     * Formally amend an already-approved assessment score with written reason, immutable prior/new history,
     * and full approval reset requiring re-approval by another authorized admin (F1.8).
     *
     * @param  array<string, mixed>  $options
     */
    public static function amendApprovedScore(
        RegistrationParticipant $regPart,
        mixed $newRawScore,
        User $actor,
        string $reason,
        array $options = []
    ): TrainingCompletionRecord {
        self::assertDisposableDatabase();
        Gate::forUser($actor)->authorize('certificates.manage');
        self::assertNoReassessmentAttempt($options);

        $normalizedScore = self::validateAndNormalizeScore($newRawScore);
        $cleanReason = self::validateWrittenReason($reason, 'amending an approved assessment score');

        return DB::transaction(function () use ($regPart, $normalizedScore, $actor, $cleanReason): TrainingCompletionRecord {
            $lockedPart = self::lockParticipantHierarchy($regPart->id);
            [$session, $training, $record] = self::prepareEditableAssessmentRecord($lockedPart);

            $currentStatus = (string) ($record->getAttribute('assessment_status') ?? self::STATUS_PENDING);
            if ($currentStatus !== self::STATUS_APPROVED) {
                throw new BookingException("Approved-score amendment applies only to approved assessments (current status: {$currentStatus}).");
            }

            $previousScore = (float) $record->assessment_score;
            if (abs($normalizedScore - $previousScore) < 0.0001) {
                throw new BookingException('Amended score must differ from the current approved score.');
            }

            $previousPassed = (bool) $record->assessment_passed;
            $previousApprovedBy = $record->getAttribute('assessment_approved_by');
            $previousApprovedAt = $record->getAttribute('assessment_approved_at');

            // F1.8: Keep attempt at 1 (error correction, NOT a reassessment attempt) and reset approval state cleanly.
            $record->assessment_score = number_format($normalizedScore, 2, '.', '');
            $record->assessment_passed = false;
            $record->is_eligible_for_certificate = false;
            $record->assessment_status = self::STATUS_SUBMITTED;
            $record->assessment_attempt = 1;
            $record->assessment_entered_by = $actor->id;
            $record->assessment_entered_at = now();
            $record->assessment_approved_by = null;
            $record->assessment_approved_at = null;
            $record->status = TrainingCompletionStatus::AwaitingReview;
            $record->eligibility_notes = $cleanReason;
            $record->save();

            AuditLog::create([
                'user_id' => $actor->id,
                'event' => 'assessment.amended',
                'subject_type' => TrainingCompletionRecord::class,
                'subject_id' => $record->id,
                'metadata' => [
                    'registration_participant_id' => $lockedPart->id,
                    'attempt' => 1,
                    'previous_score' => $previousScore,
                    'new_score' => $normalizedScore,
                    'previous_passed' => $previousPassed,
                    'previous_approved_by' => $previousApprovedBy,
                    'previous_approved_at' => $previousApprovedAt instanceof \DateTimeInterface
                        ? $previousApprovedAt->format(\DateTimeInterface::ATOM)
                        : $previousApprovedAt,
                    'amended_by' => $actor->id,
                    'amended_at' => now()->toIso8601String(),
                    'passing_score' => (float) $training->passing_score,
                    'reason' => $cleanReason,
                    'requires_reapproval' => true,
                ],
            ]);

            return $record->fresh();
        });
    }

    public static function syncCompletionRecord(RegistrationParticipant $regPart, ?User $actor = null): TrainingCompletionRecord
    {
        self::assertDisposableDatabase();
        if ($actor) {
            Gate::forUser($actor)->authorize('certificates.manage');
        }

        $eval = self::evaluateEligibility($regPart);
        $training = $regPart->registration->session->training;

        $record = TrainingCompletionRecord::query()->firstOrNew([
            'registration_participant_id' => $regPart->id,
        ]);

        $record->training_session_id = $regPart->registration->training_session_id;

        if ($record->is_locked) {
            return $record;
        }

        $record->attendance_percentage = $eval['attendance_percentage'];
        $record->financial_cleared = $eval['financial_cleared'];
        $record->is_eligible_for_certificate = $eval['is_eligible'];

        if (! (bool) $training->has_assessment) {
            $record->assessment_status = self::STATUS_NOT_REQUIRED;
        } elseif (! $record->exists || $record->getAttribute('assessment_status') === null) {
            $record->assessment_status = self::STATUS_PENDING;
        }

        if (! $record->exists || ! in_array($record->status, [
            TrainingCompletionStatus::Exempted,
            TrainingCompletionStatus::FailedAssessment,
            TrainingCompletionStatus::AwaitingReview,
            TrainingCompletionStatus::NotCompleted,
        ], true)) {
            $record->status = $eval['is_eligible']
                ? TrainingCompletionStatus::Completed
                : ($eval['attendance_percentage'] > 0 || $record->assessment_score !== null
                    ? TrainingCompletionStatus::InProgress
                    : TrainingCompletionStatus::NotStarted);
        }

        $record->save();

        return $record;
    }

    /**
     * Prepare an unlocked, configured assessment completion record inside a pessimistic lock.
     *
     * @return array{0: TrainingSession, 1: Training, 2: TrainingCompletionRecord}
     */
    private static function prepareEditableAssessmentRecord(RegistrationParticipant $lockedPart): array
    {
        $registration = $lockedPart->registration;
        $session = $registration->session;
        $training = $session->training;

        if (! in_array($registration->status, [RegistrationStatus::Confirmed, RegistrationStatus::Completed], true)) {
            throw new BookingException('Assessment scores can only be recorded for confirmed participants.');
        }

        if (! (bool) $training->has_assessment) {
            throw new BookingException('This training does not require an assessment.');
        }

        if ($training->passing_score === null) {
            throw new BookingException('Passing score policy has not been configured for this training (silent 60% fallback is disabled).');
        }

        $record = TrainingCompletionRecord::query()
            ->where('registration_participant_id', $lockedPart->id)
            ->lockForUpdate()
            ->first();

        if (! $record) {
            $record = new TrainingCompletionRecord;
            $record->training_session_id = $session->id;
            $record->registration_participant_id = $lockedPart->id;
            $record->status = TrainingCompletionStatus::InProgress;
            $record->assessment_status = self::STATUS_PENDING;
            $record->assessment_attempt = 0;
        }

        if ($record->is_locked) {
            throw new BookingException('Completion record is locked. Reopen completions with an audit reason before modifying assessment results.');
        }

        self::assertNoIssuedActiveCertificate($lockedPart->id);

        return [$session, $training, $record];
    }

    private static function assertNoIssuedActiveCertificate(int $registrationParticipantId): void
    {
        $hasIssuedCurrentCert = Certificate::query()
            ->where('registration_participant_id', $registrationParticipantId)
            ->whereNull('revoked_at')
            ->where('status', '!=', 'revoked')
            ->where(function ($query): void {
                if (Schema::hasColumn('certificates', 'is_current')) {
                    $query->where('is_current', true)->orWhereNull('is_current');
                }
            })
            ->exists();

        if ($hasIssuedCurrentCert) {
            throw new BookingException('An active valid certificate already exists for this participant; assessment results cannot be altered.');
        }
    }

    private static function assertAttendanceFinalizedForApproval(
        RegistrationParticipant $lockedPart,
        TrainingCompletionRecord $record
    ): void {
        $session = $lockedPart->registration->session;
        $training = $session->training;

        if (! self::isAttendanceFinalizedForSession($session)) {
            throw new BookingException('Cannot approve assessment before the training session has ended and attendance is finalized.');
        }

        if ($record->status === TrainingCompletionStatus::Exempted) {
            return;
        }

        if ($lockedPart->attendance === null && ! $record->is_locked) {
            throw new BookingException('Cannot approve assessment before participant attendance is recorded and finalized.');
        }

        $minAttendance = (float) ($training->min_attendance_percentage ?? 80.00);
        $attendancePct = self::calculateAttendancePercentage($lockedPart, $record);

        if ($attendancePct < $minAttendance) {
            throw new BookingException(sprintf(
                'Cannot approve assessment: finalized attendance (%.0f%%) does not meet required minimum (%.0f%%).',
                $attendancePct,
                $minAttendance
            ));
        }
    }

    /**
     * @param  array<string, mixed>  $options
     */
    private static function assertNoReassessmentAttempt(array $options): void
    {
        if ((bool) ($options['is_reassessment'] ?? false)) {
            throw new BookingException('Reassessment and additional assessment attempts are blocked under provisional F1 policy (maximum 1 original attempt).');
        }
        if (isset($options['max_attempts']) && (int) $options['max_attempts'] > 1) {
            throw new BookingException('Multiple assessment attempts (> 1) are not permitted under provisional F1 policy.');
        }
    }

    private static function validateWrittenReason(string $reason, string $actionLabel): string
    {
        $clean = trim((string) preg_replace('/\s+/', ' ', $reason));
        $alnumLength = mb_strlen((string) preg_replace('/[^a-zA-Z0-9]/u', '', $clean));
        if (mb_strlen($clean) < 5 || $alnumLength < 5) {
            throw new BookingException("A meaningful written reason (at least 5 characters) is required when {$actionLabel}.");
        }

        return $clean;
    }

    private static function validateAndNormalizeScore(mixed $rawScore): float
    {
        if (is_bool($rawScore) || is_array($rawScore) || is_object($rawScore) || $rawScore === null || $rawScore === '') {
            throw new BookingException('Assessment score is required and must be a numeric percentage between 0.00 and 100.00.');
        }

        if (is_string($rawScore)) {
            $rawScore = trim($rawScore);
            if (! preg_match('/^-?\d+(?:\.\d+)?$/', $rawScore)) {
                throw new BookingException('Assessment score must be a valid decimal number between 0.00 and 100.00.');
            }
            if (str_starts_with($rawScore, '-')) {
                throw new BookingException('Assessment score must be between 0.00 and 100.00.');
            }
            if (str_contains($rawScore, '.')) {
                [, $decimals] = explode('.', $rawScore, 2);
                if (strlen($decimals) > 2) {
                    throw new BookingException('Assessment score supports at most 2 decimal places.');
                }
            }
        } elseif (! is_int($rawScore) && ! is_float($rawScore)) {
            throw new BookingException('Assessment score must be numeric.');
        }

        $floatScore = (float) $rawScore;
        if (! is_finite($floatScore) || $floatScore < 0.0 || $floatScore > 100.0) {
            throw new BookingException('Assessment score must be between 0.00 and 100.00.');
        }

        $scaled = $floatScore * 100;
        if (abs($scaled - round($scaled)) > 0.0001) {
            throw new BookingException('Assessment score supports at most 2 decimal places.');
        }

        return round($floatScore, 2);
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
            ->with(['registration.session.training', 'registration.session', 'participant', 'attendance'])
            ->lockForUpdate()
            ->firstOrFail();
    }
}
