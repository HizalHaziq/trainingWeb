<?php

namespace App\Services;

use App\Enums\CertificateSourceType;
use App\Enums\CertificateStatus;
use App\Enums\RegistrationStatus;
use App\Enums\SessionStatus;
use App\Enums\TrainingCompletionStatus;
use App\Exceptions\BookingException;
use App\Models\AuditLog;
use App\Models\Certificate;
use App\Models\Registration;
use App\Models\RegistrationParticipant;
use App\Models\Training;
use App\Models\TrainingCompletionRecord;
use App\Models\TrainingSession;
use App\Models\User;
use App\Rules\SafePdf;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Throwable;

class CertificateEligibilityService
{
    /**
     * Evaluate eligibility of a participant based on the 7 mandatory criteria.
     * Attendance tracking is retired; training completion requires explicit authorized staff confirmation.
     *
     * @return array{
     *     is_eligible: bool,
     *     criteria: array<string, array{passed: bool, label: string, details: string}>,
     *     reasons: array<int, string>,
     *     assessment_score: ?float,
     *     assessment_passed: bool,
     *     financial_cleared: bool,
     *     evaluation_submitted: bool
     * }
     */
    public static function evaluate(RegistrationParticipant $regPart, bool $allowReissue = false): array
    {
        $regPart->loadMissing([
            'registration.session.training',
            'participant',
            'completionRecord',
            'evaluation',
            'certificate',
        ]);

        $registration = $regPart->registration;
        $session = $registration->session;
        $training = $session->training;
        $completion = $regPart->completionRecord;
        $evaluation = $regPart->evaluation;
        $existingCert = $regPart->certificate;

        // 1. Training Session Status
        $sessionCompleted = $session->allowsCompletionReview() && (in_array($session->status, [SessionStatus::Completed, SessionStatus::Closed], true)
            || $session->completion_finalized_at !== null);

        // 2. Knowledge Assessment
        $hasAssessment = (bool) $training->has_assessment;
        $passingScore = $training->passing_score !== null ? (float) $training->passing_score : null;
        $assessmentScore = $completion?->assessment_score !== null ? (float) $completion->assessment_score : null;
        $hasThreshold = $passingScore !== null && $passingScore >= 0 && $passingScore <= 100;
        $approvedExemption = $completion?->status === TrainingCompletionStatus::Exempted && $completion->isApproved();
        $assessmentPassed = ! $hasAssessment || ($hasThreshold && ($approvedExemption
            || ($assessmentScore !== null && $assessmentScore >= $passingScore && $assessmentScore <= 100)));
        $assessmentDetails = match (true) {
            ! $hasAssessment => 'No assessment required',
            ! $hasThreshold => 'Set an explicit passing score for this programme before issuing a certificate.',
            $approvedExemption => 'Staff-approved exemption',
            $assessmentScore === null => 'A recorded assessment score is required.',
            default => sprintf('Score: %.2f%% (Passing: %.2f%%)', $assessmentScore, $passingScore),
        };

        // 3. Financial Clearance
        $financialCleared = false;
        if ($completion && $completion->financial_cleared) {
            $financialCleared = true;
        } elseif ($registration->sponsorship === 'company') {
            $financialCleared = true;
        } elseif (in_array($registration->status, [RegistrationStatus::Confirmed, RegistrationStatus::Completed], true)) {
            $financialCleared = true;
        }

        // 4. Registration Status
        $regStatusPassed = $regPart->withdrawn_at === null
            && in_array($registration->status, [RegistrationStatus::Confirmed, RegistrationStatus::Completed], true);

        // 5. Explicit Authorized Staff Completion Confirmation
        $completionPassed = $completion !== null
            && in_array($completion->status, [TrainingCompletionStatus::Completed, TrainingCompletionStatus::Exempted], true)
            && $completion->isApproved();

        $completionDetails = match (true) {
            $completion === null => 'Awaiting authorized staff completion confirmation',
            $completionPassed => $completion->status->label().' (staff approved)',
            in_array($completion->status, [TrainingCompletionStatus::Completed, TrainingCompletionStatus::Exempted], true) => 'Authorized staff approval required',
            default => $completion->status->label(),
        };

        // 6. Course Evaluation
        $evalRequired = (bool) ($session->evaluation_required ?? false);
        $evalSubmitted = $evaluation?->submitted_at !== null;
        $evaluationPassed = ! $evalRequired || $evalSubmitted;

        // 7. No Active Duplicate Valid Certificate
        $duplicateCheckPassed = true;
        if (! $allowReissue && $existingCert && $existingCert->isValid()) {
            $duplicateCheckPassed = false;
        }

        $criteria = [
            'session_status' => [
                'passed' => $sessionCompleted,
                'label' => 'Session Concluded',
                'details' => 'Session is completed or finalized',
            ],
            'assessment' => [
                'passed' => $assessmentPassed,
                'label' => 'Knowledge Assessment',
                'details' => $assessmentDetails,
            ],
            'financial' => [
                'passed' => $financialCleared,
                'label' => 'Financial Clearance',
                'details' => $financialCleared ? 'Cleared' : 'Financial clearance pending',
            ],
            'registration' => [
                'passed' => $regStatusPassed,
                'label' => 'Registration Status',
                'details' => $regPart->withdrawn_at ? 'Participant withdrew' : ucfirst($registration->status->value),
            ],
            'completion' => [
                'passed' => $completionPassed,
                'label' => 'Training Completion',
                'details' => $completionDetails,
            ],
            'evaluation' => [
                'passed' => $evaluationPassed,
                'label' => 'Course Feedback Evaluation',
                'details' => $evalRequired ? ($evalSubmitted ? 'Feedback submitted' : 'Feedback pending') : 'Feedback optional',
            ],
            'duplicate_check' => [
                'passed' => $duplicateCheckPassed,
                'label' => 'Unique Issuance Check',
                'details' => $duplicateCheckPassed ? 'No duplicate active certificate' : 'Active valid certificate already exists',
            ],
        ];

        $reasons = [];
        foreach ($criteria as $item) {
            if (! $item['passed']) {
                $reasons[] = $item['label'].': '.$item['details'];
            }
        }

        $isEligible = empty($reasons);

        return [
            'is_eligible' => $isEligible,
            'criteria' => $criteria,
            'reasons' => $reasons,
            'assessment_score' => $assessmentScore,
            'assessment_passed' => $assessmentPassed,
            'financial_cleared' => $financialCleared,
            'evaluation_submitted' => $evalSubmitted,
        ];
    }

    /**
     * Ensure a TrainingCompletionRecord exists and sync its eligibility state without auto-completing participants.
     */
    public static function syncCompletionRecord(RegistrationParticipant $regPart, ?User $actor = null): TrainingCompletionRecord
    {
        if ($actor) {
            Gate::forUser($actor)->authorize('certificates.manage');
        }

        return DB::transaction(function () use ($regPart, $actor): TrainingCompletionRecord {
            $sessionId = $regPart->registration()->value('training_session_id');
            $session = TrainingSession::whereKey($sessionId)->lockForUpdate()->firstOrFail();
            $regPart = RegistrationParticipant::with(['registration.session.training', 'certificate', 'evaluation'])
                ->whereKey($regPart->id)->lockForUpdate()->firstOrFail();
            $record = TrainingCompletionRecord::where('registration_participant_id', $regPart->id)
                ->lockForUpdate()->firstOrNew([], [
                    'registration_participant_id' => $regPart->id,
                    'training_session_id' => $sessionId,
                    'status' => TrainingCompletionStatus::AwaitingReview,
                ]);

            if ($record->is_locked || $session->completion_finalized_at !== null) {
                return $record;
            }

            $before = $record->exists ? $record->only(['status', 'financial_cleared', 'is_eligible_for_certificate']) : null;

            if (! $record->financial_cleared && ($regPart->registration->sponsorship === 'company'
                || in_array($regPart->registration->status, [RegistrationStatus::Confirmed, RegistrationStatus::Completed], true))) {
                $record->financial_cleared = true;
                $record->clearance_type = $regPart->registration->sponsorship === 'company' ? 'company_invoiced' : 'manual_clearance';
            }

            $regPart->setRelation('completionRecord', $record);
            $evaluation = self::evaluate($regPart);
            $record->is_eligible_for_certificate = $evaluation['is_eligible'];
            $record->eligibility_notes = empty($evaluation['reasons']) ? 'Meets all issuance requirements.' : implode('; ', $evaluation['reasons']);

            if ($record->isDirty()) {
                $record->save();
                AuditLog::create([
                    'user_id' => $actor?->id,
                    'event' => 'completion.synchronized',
                    'subject_type' => TrainingCompletionRecord::class,
                    'subject_id' => $record->id,
                    'metadata' => ['before' => $before, 'after' => $record->only(['status', 'financial_cleared', 'is_eligible_for_certificate'])],
                ]);
            }

            return $record;
        }, 5);
    }

    /**
     * Explicitly confirm participant training completion by authorized staff.
     *
     * @throws BookingException
     */
    public static function approveCompletion(
        RegistrationParticipant $regPart,
        User $actor,
        ?string $notes = null,
        TrainingCompletionStatus $status = TrainingCompletionStatus::Completed
    ): TrainingCompletionRecord {
        Gate::forUser($actor)->authorize('certificates.manage');

        if (! in_array($status, [TrainingCompletionStatus::Completed, TrainingCompletionStatus::Exempted], true)) {
            throw new BookingException('Only Completed or Exempted statuses can be approved.');
        }

        return DB::transaction(function () use ($regPart, $actor, $notes, $status): TrainingCompletionRecord {
            $sessionId = $regPart->registration()->value('training_session_id');
            $session = TrainingSession::whereKey($sessionId)->lockForUpdate()->firstOrFail();
            $regPart = RegistrationParticipant::with(['registration.session.training', 'certificate', 'evaluation'])
                ->whereKey($regPart->id)->lockForUpdate()->firstOrFail();

            if ($regPart->withdrawn_at !== null || ! $session->allowsCompletionReview()) {
                throw new BookingException('Completion approval requires an ended session that took place.');
            }
            if (! in_array($regPart->registration->status, [RegistrationStatus::Confirmed, RegistrationStatus::Completed], true)) {
                throw new BookingException('Only confirmed or completed registrations can be marked completed.');
            }

            $record = TrainingCompletionRecord::where('registration_participant_id', $regPart->id)
                ->lockForUpdate()->firstOrNew([], [
                    'registration_participant_id' => $regPart->id,
                    'training_session_id' => $sessionId,
                    'status' => TrainingCompletionStatus::AwaitingReview,
                ]);

            if ($record->is_locked || $session->completion_finalized_at !== null) {
                throw new BookingException('Completion records for this session are locked. Reopen completions before making adjustments.');
            }

            $before = $record->exists ? $record->only(['status', 'approved_by', 'is_eligible_for_certificate']) : null;

            if (! $record->financial_cleared && ($regPart->registration->sponsorship === 'company'
                || in_array($regPart->registration->status, [RegistrationStatus::Confirmed, RegistrationStatus::Completed], true))) {
                $record->financial_cleared = true;
                $record->clearance_type = $regPart->registration->sponsorship === 'company' ? 'company_invoiced' : 'manual_clearance';
            }

            $record->status = $status;
            $record->approved_by = $actor->id;
            $record->approved_at = now();
            if ($notes !== null && trim($notes) !== '') {
                $record->exception_reason = trim($notes);
            }

            $regPart->setRelation('completionRecord', $record);
            $evaluation = self::evaluate($regPart);
            $record->is_eligible_for_certificate = $evaluation['is_eligible'];
            $record->eligibility_notes = empty($evaluation['reasons']) ? 'Meets all issuance requirements.' : implode('; ', $evaluation['reasons']);
            $record->save();

            AuditLog::create([
                'user_id' => $actor->id,
                'event' => 'completion.approved',
                'subject_type' => TrainingCompletionRecord::class,
                'subject_id' => $record->id,
                'metadata' => [
                    'before' => $before,
                    'after' => $record->only(['status', 'approved_by', 'is_eligible_for_certificate']),
                    'notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : null,
                ],
            ]);

            return $record;
        }, 5);
    }

    /**
     * Explicitly mark a participant as not completed by authorized staff.
     *
     * @throws BookingException
     */
    public static function markNotCompleted(
        RegistrationParticipant $regPart,
        User $actor,
        ?string $reason = null
    ): TrainingCompletionRecord {
        Gate::forUser($actor)->authorize('certificates.manage');

        return DB::transaction(function () use ($regPart, $actor, $reason): TrainingCompletionRecord {
            $sessionId = $regPart->registration()->value('training_session_id');
            $session = TrainingSession::whereKey($sessionId)->lockForUpdate()->firstOrFail();
            $regPart = RegistrationParticipant::with(['registration.session.training', 'certificate', 'evaluation'])
                ->whereKey($regPart->id)->lockForUpdate()->firstOrFail();

            $record = TrainingCompletionRecord::where('registration_participant_id', $regPart->id)
                ->lockForUpdate()->firstOrNew([], [
                    'registration_participant_id' => $regPart->id,
                    'training_session_id' => $sessionId,
                    'status' => TrainingCompletionStatus::AwaitingReview,
                ]);

            if ($record->is_locked || $session->completion_finalized_at !== null) {
                throw new BookingException('Completion records for this session are locked. Reopen completions before making adjustments.');
            }

            $before = $record->exists ? $record->only(['status', 'approved_by', 'is_eligible_for_certificate']) : null;

            $record->status = TrainingCompletionStatus::NotCompleted;
            $record->approved_by = null;
            $record->approved_at = null;
            $record->exception_reason = $reason !== null && trim($reason) !== '' ? trim($reason) : null;

            $regPart->setRelation('completionRecord', $record);
            $evaluation = self::evaluate($regPart);
            $record->is_eligible_for_certificate = false;
            $record->eligibility_notes = implode('; ', $evaluation['reasons']);
            $record->save();

            AuditLog::create([
                'user_id' => $actor->id,
                'event' => 'completion.marked_not_completed',
                'subject_type' => TrainingCompletionRecord::class,
                'subject_id' => $record->id,
                'metadata' => [
                    'before' => $before,
                    'after' => $record->only(['status', 'approved_by', 'is_eligible_for_certificate']),
                    'reason' => $record->exception_reason,
                ],
            ]);

            return $record;
        }, 5);
    }

    /**
     * Batch sync and evaluate all confirmed participants in a training session.
     *
     * @return array<int, array{participant_id: int, name: string, completion_status: string, is_eligible: bool}>
     */
    public static function batchSyncSession(TrainingSession $session, ?User $actor = null): array
    {
        $participants = RegistrationParticipant::query()->notWithdrawn()
            ->whereHas('registration', function ($query) use ($session): void {
                $query->where('training_session_id', $session->id)
                    ->whereIn('status', [RegistrationStatus::Confirmed, RegistrationStatus::Completed]);
            })
            ->with(['participant.company', 'registration.company', 'completionRecord', 'certificate', 'evaluation'])
            ->join('participants', 'registration_participants.participant_id', '=', 'participants.id')
            ->orderBy('participants.full_name')
            ->select('registration_participants.*')
            ->get();

        $results = [];

        foreach ($participants as $part) {
            $record = self::syncCompletionRecord($part, $actor);
            $results[] = [
                'participant_id' => $part->id,
                'name' => $part->participant->full_name,
                'completion_status' => $record->status->value,
                'is_eligible' => $record->is_eligible_for_certificate,
            ];
        }

        return $results;
    }

    /**
     * Issue an official certificate for a participant.
     *
     * @throws BookingException
     */
    public static function issueCertificate(
        RegistrationParticipant $regPart,
        User $actor,
        array $options = []
    ): Certificate {
        Gate::forUser($actor)->authorize('certificates.manage');

        $sessionId = $regPart->registration()->value('training_session_id');
        $artifact = null;
        try {
            return DB::transaction(function () use ($regPart, $actor, $options, $sessionId, &$artifact): Certificate {
                $session = TrainingSession::whereKey($sessionId)->lockForUpdate()->firstOrFail();
                $training = Training::whereKey($session->training_id)->lockForUpdate()->firstOrFail();
                $registration = Registration::whereKey($regPart->registration_id)->lockForUpdate()->firstOrFail();
                $regPart = RegistrationParticipant::with([
                    'registration.session.training.category', 'registration.session.instructor',
                    'registration.company', 'participant.company', 'completionRecord', 'evaluation',
                ])->whereKey($regPart->id)->lockForUpdate()->firstOrFail();
                if ($registration->training_session_id !== $session->id || $regPart->registration_id !== $registration->id) {
                    throw new BookingException('The registration has changed. Refresh the completion record and try again.');
                }
                $session->setRelation('training', $training);
                $registration->setRelation('session', $session);
                $regPart->setRelation('registration', $registration);
                $existing = Certificate::where('registration_participant_id', $regPart->id)->lockForUpdate()->first();
                $regPart->setRelation('certificate', $existing);
                $evaluation = self::evaluate($regPart, $options['allow_reissue'] ?? false);
                if (! $evaluation['is_eligible']) {
                    throw new BookingException('Participant is not eligible for certificate issuance: '.implode('; ', $evaluation['reasons']));
                }
                if ($existing !== null) {
                    throw new BookingException('Certificate versioning requires an approved schema change. The existing certificate has been preserved.');
                }

                $session = $regPart->registration->session;
                $training = $session->training;
                $participant = $regPart->participant;
                $completion = $regPart->completionRecord ?? self::syncCompletionRecord($regPart, $actor);

                // Generate unique certificate number
                $certNumber = CertificateNumberService::generateNextNumber();

                // Calculate expiration date if course specifies validity
                $validityMonths = $training->certificate_validity_months;
                $expiresAt = $validityMonths ? now()->addMonths($validityMonths) : null;

                // Prepare snapshot
                $snapshot = [
                    'participant_name' => $participant->full_name,
                    'participant_id_number' => $participant->id_number,
                    'participant_email' => $participant->email,
                    'company_name' => $regPart->registration->sponsorship === 'company' ? $regPart->registration->companyDisplayName() : null,
                    'training_title' => $training->title,
                    'training_code' => $training->public_id,
                    'training_category' => $training->category?->name,
                    'session_dates' => sprintf(
                        '%s to %s',
                        $session->starts_at->format('d M Y'),
                        $session->ends_at->format('d M Y')
                    ),
                    'session_duration_minutes' => $training->duration_minutes,
                    'instructor_name' => $session->instructor?->name ?? 'Lead Instructor',
                    'instructor_title' => $session->instructor?->title ?? 'Certified Trainer',
                    'signatory_name' => $training->signatory_name ?? config('app.name'),
                    'signatory_title' => $training->signatory_title ?? 'Director of Training & Certification',
                    'certificate_heading' => $training->certificate_heading ?? 'Certificate of Completion',
                    'completion_date' => $session->ends_at->toDateString(),
                    'issued_date' => now()->toDateString(),
                ];

                $certificate = Certificate::create([
                    'registration_participant_id' => $regPart->id,
                    'training_completion_record_id' => $completion->id,
                    'training_session_id' => $session->id,
                    'training_id' => $training->id,
                    'participant_id' => $participant->id,
                    'approved_by' => $actor->id,
                    'number' => $certNumber,
                    'status' => CertificateStatus::Valid,
                    'issued_at' => now(),
                    'expires_at' => $expiresAt,
                    'snapshot' => $snapshot,
                    'download_count' => 0,
                ]);

                $artifact = CertificatePdfService::storePdf($certificate);
                $updateAttrs = [
                    'file_path' => $artifact['path'],
                    'snapshot' => array_merge($certificate->snapshot, [
                        'source_type' => CertificateSourceType::SystemGenerated->value,
                        'pdf_sha256' => $artifact['sha256'],
                        'pdf_bytes' => $artifact['bytes'],
                    ]),
                ];
                if (Certificate::supportsSourceMetadataSchema($certificate->getConnectionName())) {
                    $updateAttrs['source_type'] = CertificateSourceType::SystemGenerated;
                    $updateAttrs['file_sha256'] = $artifact['sha256'];
                    $updateAttrs['file_size_bytes'] = $artifact['bytes'];
                }
                $certificate->updateQuietly($updateAttrs);

                AuditLog::create([
                    'user_id' => $actor->id,
                    'event' => 'certificate.issued',
                    'subject_type' => Certificate::class,
                    'subject_id' => $certificate->id,
                    'metadata' => [
                        'source_type' => CertificateSourceType::SystemGenerated->value,
                        'pdf_sha256' => $artifact['sha256'],
                    ],
                ]);

                DB::afterCommit(fn () => NotificationService::sendCertificateIssued($certificate));

                return $certificate;
            });
        } catch (Throwable $exception) {
            if ($artifact !== null) {
                CertificatePdfService::discardUncommittedPdf($artifact);
            }

            throw $exception;
        }
    }

    /**
     * Method B: Issue an authorized certificate backed by a manually uploaded PDF file.
     *
     * Enforces:
     * - `certificates.manage` staff authorization.
     * - Full certificate eligibility & staff completion approval rules (manual upload NEVER bypasses eligibility).
     * - Versioning/non-overwrite gate (existing certificates are preserved).
     * - Strict PDF content validation (`SafePdf` + Poppler `pdfinfo`/`pdfdetach`).
     * - Antivirus scanning via `MalwareScanService` where installed.
     * - Private atomic storage with SHA-256 integrity recording and immutable audit log.
     *
     * @param  array{
     *     issued_at?: string|\DateTimeInterface|null,
     *     expires_at?: string|\DateTimeInterface|null,
     *     certificate_number?: ?string,
     *     manual_notes?: ?string,
     * }  $options
     *
     * @throws BookingException
     */
    public static function issueManualCertificate(
        RegistrationParticipant $regPart,
        User $actor,
        UploadedFile $uploadedPdf,
        array $options = []
    ): Certificate {
        Gate::forUser($actor)->authorize('certificates.manage');

        if (! Certificate::supportsSourceMetadataSchema()) {
            throw new BookingException('Manual issuance requires the approved certificate source and integrity fields.');
        }

        $validator = Validator::make(
            ['certificate_pdf' => $uploadedPdf],
            ['certificate_pdf' => ['required', 'file', new SafePdf]]
        );

        if ($validator->fails()) {
            throw new BookingException((string) $validator->errors()->first('certificate_pdf'));
        }

        $scanResult = MalwareScanService::scanFile((string) $uploadedPdf->getRealPath());

        $sessionId = $regPart->registration()->value('training_session_id');
        $artifact = null;

        try {
            return DB::transaction(function () use ($regPart, $actor, $uploadedPdf, $options, $scanResult, $sessionId, &$artifact): Certificate {
                $session = TrainingSession::whereKey($sessionId)->lockForUpdate()->firstOrFail();
                $training = Training::whereKey($session->training_id)->lockForUpdate()->firstOrFail();
                $registration = Registration::whereKey($regPart->registration_id)->lockForUpdate()->firstOrFail();
                $regPart = RegistrationParticipant::with([
                    'registration.session.training.category',
                    'registration.session.instructor',
                    'registration.company',
                    'participant.company',
                    'completionRecord',
                    'evaluation',
                ])->whereKey($regPart->id)->lockForUpdate()->firstOrFail();

                if ($registration->training_session_id !== $session->id || $regPart->registration_id !== $registration->id) {
                    throw new BookingException('The registration has changed. Refresh the completion record and try again.');
                }

                $session->setRelation('training', $training);
                $registration->setRelation('session', $session);
                $regPart->setRelation('registration', $registration);

                $existing = Certificate::where('registration_participant_id', $regPart->id)->lockForUpdate()->first();
                $regPart->setRelation('certificate', $existing);

                // Manual upload MUST respect all certificate eligibility & approval rules
                $evaluation = self::evaluate($regPart, allowReissue: false);
                if (! $evaluation['is_eligible']) {
                    throw new BookingException('Participant is not eligible for certificate issuance: '.implode('; ', $evaluation['reasons']));
                }

                if ($existing !== null) {
                    throw new BookingException('Certificate versioning requires an approved schema change. The existing certificate has been preserved.');
                }

                $participant = $regPart->participant;
                $completion = $regPart->completionRecord ?? self::syncCompletionRecord($regPart, $actor);

                $customNumber = filled($options['certificate_number'] ?? null)
                    ? strtoupper(trim((string) $options['certificate_number']))
                    : null;

                if ($customNumber !== null) {
                    if (! preg_match('/\A[A-Za-z0-9][A-Za-z0-9_-]{2,79}\z/', $customNumber)) {
                        throw new BookingException('Certificate number must be 3–80 alphanumeric characters, hyphens, or underscores.');
                    }
                    if (Certificate::where('number', $customNumber)->exists()) {
                        throw new BookingException("Certificate number {$customNumber} is already in use.");
                    }
                    $certNumber = $customNumber;
                } else {
                    $certNumber = CertificateNumberService::generateNextNumber();
                }

                $issuedAt = filled($options['issued_at'] ?? null)
                    ? CarbonImmutable::parse($options['issued_at'])
                    : now()->toImmutable();

                $expiresAt = null;
                if (filled($options['expires_at'] ?? null)) {
                    $expiresAt = CarbonImmutable::parse($options['expires_at']);
                    if ($expiresAt->lte($issuedAt)) {
                        throw new BookingException('Certificate expiry date must be after the issue date.');
                    }
                } elseif ($training->certificate_validity_months) {
                    $expiresAt = $issuedAt->addMonths($training->certificate_validity_months);
                }

                $sanitizedFilename = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) $uploadedPdf->getClientOriginalName()) ?: "{$certNumber}.pdf";
                $sanitizedFilename = mb_substr($sanitizedFilename, 0, 255);
                $manualNotes = filled($options['manual_notes'] ?? null) ? mb_substr(trim((string) $options['manual_notes']), 0, 1000) : null;

                $companyName = $regPart->registration->sponsorship === 'company' ? $regPart->registration->companyDisplayName() : null;

                $snapshot = [
                    'source_type' => CertificateSourceType::ManualUpload->value,
                    'participant_name' => $participant->full_name,
                    'participant_id_number' => $participant->id_number,
                    'participant_email' => $participant->email,
                    'company_name' => $companyName,
                    'training_title' => $training->title,
                    'training_code' => $training->public_id,
                    'training_category' => $training->category?->name,
                    'session_dates' => sprintf(
                        '%s to %s',
                        $session->starts_at->format('d M Y'),
                        $session->ends_at->format('d M Y')
                    ),
                    'session_duration_minutes' => $training->duration_minutes,
                    'instructor_name' => $session->instructor?->name ?? 'Lead Instructor',
                    'instructor_title' => $session->instructor?->title ?? 'Certified Trainer',
                    'signatory_name' => $training->signatory_name ?? config('app.name'),
                    'signatory_title' => $training->signatory_title ?? 'Director of Training & Certification',
                    'certificate_heading' => $training->certificate_heading ?? 'Certificate of Completion',
                    'completion_date' => $session->ends_at->toDateString(),
                    'issued_date' => $issuedAt->toDateString(),
                    'uploaded_by_name' => $actor->name,
                    'original_filename' => $sanitizedFilename,
                    'malware_scan_status' => $scanResult['status'],
                ];

                $createPayload = [
                    'registration_participant_id' => $regPart->id,
                    'training_completion_record_id' => $completion->id,
                    'training_session_id' => $session->id,
                    'training_id' => $training->id,
                    'participant_id' => $participant->id,
                    'approved_by' => $actor->id,
                    'number' => $certNumber,
                    'status' => CertificateStatus::Valid,
                    'issued_at' => $issuedAt,
                    'expires_at' => $expiresAt,
                    'snapshot' => $snapshot,
                    'download_count' => 0,
                ];

                if (Certificate::supportsSourceMetadataSchema()) {
                    $createPayload['source_type'] = CertificateSourceType::ManualUpload;
                    $createPayload['uploaded_by'] = $actor->id;
                    $createPayload['uploaded_at'] = now();
                    $createPayload['original_filename'] = $sanitizedFilename;
                    $createPayload['malware_scan_status'] = $scanResult['status'];
                    $createPayload['manual_notes'] = $manualNotes;
                }

                $certificate = Certificate::create($createPayload);

                $artifact = CertificatePdfService::storeUploadedPdf($certificate, (string) $uploadedPdf->getRealPath());

                $fileUpdate = [
                    'file_path' => $artifact['path'],
                    'snapshot' => array_merge($certificate->snapshot, [
                        'pdf_sha256' => $artifact['sha256'],
                        'pdf_bytes' => $artifact['bytes'],
                    ]),
                ];

                if (Certificate::supportsSourceMetadataSchema($certificate->getConnectionName())) {
                    $fileUpdate['file_sha256'] = $artifact['sha256'];
                    $fileUpdate['file_size_bytes'] = $artifact['bytes'];
                }

                $certificate->updateQuietly($fileUpdate);

                AuditLog::create([
                    'user_id' => $actor->id,
                    'event' => 'certificate.manual_uploaded',
                    'subject_type' => Certificate::class,
                    'subject_id' => $certificate->id,
                    'metadata' => [
                        'certificate_number' => $certificate->number,
                        'source_type' => CertificateSourceType::ManualUpload->value,
                        'participant_id' => $participant->id,
                        'training_session_id' => $session->id,
                        'original_filename' => $sanitizedFilename,
                        'pdf_sha256' => $artifact['sha256'],
                        'pdf_bytes' => $artifact['bytes'],
                        'malware_scan_status' => $scanResult['status'],
                        'manual_notes' => $manualNotes,
                    ],
                ]);

                DB::afterCommit(fn () => NotificationService::sendCertificateIssued($certificate));

                return $certificate->fresh();
            });
        } catch (Throwable $exception) {
            if ($artifact !== null) {
                CertificatePdfService::discardUncommittedPdf($artifact);
            }

            throw $exception;
        }
    }

    /**
     * Revoke an issued certificate.
     */
    public static function revokeCertificate(Certificate $certificate, User $actor, string $reason): Certificate
    {
        Gate::forUser($actor)->authorize('certificates.manage');
        $reason = trim($reason);
        if ($reason === '' || mb_strlen($reason) > 1000) {
            throw new BookingException('Provide a revocation reason of up to 1,000 characters.');
        }

        $artifact = null;
        try {
            return DB::transaction(function () use ($certificate, $actor, $reason, &$artifact): Certificate {
                $current = Certificate::whereKey($certificate->id)->lockForUpdate()->firstOrFail();
                if ($current->isRevoked()) {
                    return $current;
                }

                $disk = Storage::disk('local');
                if (! $current->file_path || ! $disk->exists($current->file_path)) {
                    throw new BookingException('Restore the original certificate PDF before revoking.');
                }

                $originalHash = hash_file('sha256', $disk->path($current->file_path));
                if ($originalHash === false || ! hash_equals($current->snapshot['pdf_sha256'] ?? $originalHash, $originalHash)) {
                    throw new BookingException('The original certificate PDF failed its integrity check.');
                }

                $current->fill([
                    'status' => CertificateStatus::Revoked,
                    'revoked_at' => now(),
                    'revoked_by' => $actor->id,
                    'revocation_reason' => $reason,
                ]);
                $artifact = CertificatePdfService::storePdf($current);
                $current->snapshot = array_merge($current->snapshot ?? [], [
                    'revoked_pdf_path' => $artifact['path'],
                    'revoked_pdf_sha256' => $artifact['sha256'],
                ]);
                $current->save();

                AuditLog::create([
                    'user_id' => $actor->id,
                    'event' => 'certificate.revoked',
                    'subject_type' => Certificate::class,
                    'subject_id' => $current->id,
                    'metadata' => ['pdf_sha256' => $originalHash, 'revoked_pdf_sha256' => $artifact['sha256']],
                ]);

                DB::afterCommit(fn () => NotificationService::sendCertificateRevoked($current));

                return $current;
            });
        } catch (Throwable $exception) {
            if ($artifact !== null) {
                CertificatePdfService::discardUncommittedPdf($artifact);
            }

            throw $exception;
        }
    }
}
