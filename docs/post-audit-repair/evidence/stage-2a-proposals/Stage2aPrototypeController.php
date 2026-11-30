<?php

namespace Stage2aProposals;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\RegistrationParticipant;
use App\Models\TrainingCompletionRecord;
use App\Models\TrainingSession;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * Isolated Approval F1 / Stage 2A UI prototype controller for PHPUnit & Playwright verification
 * against the disposable Stage 2A database and isolated storage.
 */
class Stage2aPrototypeController extends Controller
{
    public function completions(Request $request): View
    {
        Gate::authorize('certificates.manage');

        $sessions = TrainingSession::query()
            ->with([
                'training',
                'registrations.registrationParticipants.participant',
                'registrations.registrationParticipants.attendance',
                'registrations.registrationParticipants.completionRecord',
                'registrations.registrationParticipants.evaluation',
            ])
            ->whereIn('status', ['completed', 'closed', 'open'])
            ->orderByDesc('id')
            ->get();

        $attendees = collect();
        $userIds = collect();
        $recordIds = collect();

        foreach ($sessions as $session) {
            foreach ($session->registrations as $registration) {
                if (! in_array($registration->status->value, ['confirmed', 'completed'], true)) {
                    continue;
                }
                foreach ($registration->registrationParticipants as $regPart) {
                    $evaluation = Stage2aAssessmentService::evaluateEligibility($regPart);
                    $currentCert = Stage2aCertificateVersioningService::currentForAttendee($regPart->id);
                    $record = $regPart->completionRecord;
                    if ($record) {
                        $recordIds->push($record->id);
                        foreach (['assessment_entered_by', 'assessment_approved_by'] as $col) {
                            if ($record->getAttribute($col)) {
                                $userIds->push((int) $record->getAttribute($col));
                            }
                        }
                    }

                    $attendees->push([
                        'session' => $session,
                        'training' => $session->training,
                        'regPart' => $regPart,
                        'participant' => $regPart->participant,
                        'attendance' => $regPart->attendance,
                        'record' => $record,
                        'evaluation' => $evaluation,
                        'currentCertificate' => $currentCert,
                    ]);
                }
            }
        }

        $auditLogsByRecord = $recordIds->isNotEmpty()
            ? AuditLog::query()
                ->where('subject_type', TrainingCompletionRecord::class)
                ->whereIn('subject_id', $recordIds->unique()->values()->all())
                ->where('event', 'like', 'assessment.%')
                ->orderByDesc('id')
                ->get()
                ->groupBy('subject_id')
            : collect();

        foreach ($auditLogsByRecord->flatten() as $log) {
            if ($log->user_id) {
                $userIds->push((int) $log->user_id);
            }
        }

        $actorNames = $userIds->isNotEmpty()
            ? User::query()->whereIn('id', $userIds->unique()->values()->all())->pluck('name', 'id')->all()
            : [];

        return view('stage2a::completions', [
            'attendees' => $attendees,
            'auditLogsByRecord' => $auditLogsByRecord,
            'actorNames' => $actorNames,
            'currentUserId' => (int) $request->user()->id,
        ]);
    }

    public function recordScore(Request $request, RegistrationParticipant $regPart): RedirectResponse
    {
        Gate::authorize('certificates.manage');

        try {
            $mode = $request->input('mode') === 'draft' ? 'draft' : 'submit';
            $record = Stage2aAssessmentService::recordScore(
                $regPart,
                $request->input('score'),
                $request->user(),
                [
                    'mode' => $mode,
                    'is_reassessment' => (bool) $request->boolean('is_reassessment'),
                    'notes' => (string) $request->input('notes', ''),
                ]
            );

            $statusLabel = $mode === 'draft'
                ? 'saved as Draft (not yet submitted for approval)'
                : 'submitted for two-person approval';

            return back()->with('stage2a_success', "Score {$record->assessment_score}% {$statusLabel} (Attempt #{$record->getAttribute('assessment_attempt')}).");
        } catch (\Throwable $e) {
            return back()->with('stage2a_error', $e->getMessage());
        }
    }

    public function submitScore(Request $request, RegistrationParticipant $regPart): RedirectResponse
    {
        Gate::authorize('certificates.manage');

        try {
            $rawScore = $request->filled('score') ? $request->input('score') : null;
            $record = Stage2aAssessmentService::submitForApproval(
                $regPart,
                $request->user(),
                $rawScore,
                [
                    'is_reassessment' => (bool) $request->boolean('is_reassessment'),
                    'notes' => (string) $request->input('notes', ''),
                ]
            );

            return back()->with('stage2a_success', "Score {$record->assessment_score}% submitted for second-person approval.");
        } catch (\Throwable $e) {
            return back()->with('stage2a_error', $e->getMessage());
        }
    }

    public function approveScore(Request $request, RegistrationParticipant $regPart): RedirectResponse
    {
        Gate::authorize('certificates.manage');

        try {
            $record = Stage2aAssessmentService::approveAssessment(
                $regPart,
                $request->user(),
                ['notes' => (string) $request->input('notes', '')]
            );

            $outcome = $record->assessment_passed ? 'PASSED & Eligible' : 'FAILED (Certificate Blocked)';

            return back()->with('stage2a_success', "Assessment approved & finalized: {$record->assessment_score}% ({$outcome}).");
        } catch (\Throwable $e) {
            return back()->with('stage2a_error', $e->getMessage());
        }
    }

    public function rejectScore(Request $request, RegistrationParticipant $regPart): RedirectResponse
    {
        Gate::authorize('certificates.manage');

        try {
            $record = Stage2aAssessmentService::rejectAssessment(
                $regPart,
                $request->user(),
                (string) $request->input('reason', '')
            );

            return back()->with('stage2a_success', "Assessment ({$record->assessment_score}%) rejected and returned for correction.");
        } catch (\Throwable $e) {
            return back()->with('stage2a_error', $e->getMessage());
        }
    }

    public function amendScore(Request $request, RegistrationParticipant $regPart): RedirectResponse
    {
        Gate::authorize('certificates.manage');

        try {
            $record = Stage2aAssessmentService::amendApprovedScore(
                $regPart,
                $request->input('score'),
                $request->user(),
                (string) $request->input('reason', ''),
                ['is_reassessment' => (bool) $request->boolean('is_reassessment')]
            );

            return back()->with('stage2a_success', "Approved score amended to {$record->assessment_score}% with audit history; approval state reset and awaiting second-person re-approval.");
        } catch (\Throwable $e) {
            return back()->with('stage2a_error', $e->getMessage());
        }
    }

    public function syncAndIssue(Request $request, RegistrationParticipant $regPart): RedirectResponse
    {
        Gate::authorize('certificates.manage');

        try {
            $cert = Stage2aCertificateVersioningService::issueInitial($regPart, $request->user());

            return redirect()
                ->route('stage2a.certificates.show', ['certificate' => $cert->id])
                ->with('stage2a_success', "Initial certificate {$cert->number} (Version {$cert->version}) issued successfully.");
        } catch (\Throwable $e) {
            return back()->with('stage2a_error', $e->getMessage());
        }
    }

    public function showCertificate(Request $request, int $certificate): View
    {
        Gate::authorize('certificates.manage');

        $cert = Stage2aCertificate::query()
            ->with(['training', 'session.instructor', 'participant.company', 'previousCertificate', 'supersededByCertificate'])
            ->findOrFail($certificate);

        $history = Stage2aCertificateVersioningService::historyForAttendee($cert->registration_participant_id);

        return view('stage2a::certificate-detail', [
            'certificate' => $cert,
            'effectiveStatus' => Stage2aCertificateVersioningService::effectiveStatus($cert),
            'history' => $history,
            'reissueRequestUuid' => (string) Str::uuid(),
        ]);
    }

    public function reissueCertificate(Request $request, int $certificate): RedirectResponse
    {
        Gate::authorize('certificates.manage');

        $target = Stage2aCertificate::query()->findOrFail($certificate);

        try {
            $result = Stage2aCertificateVersioningService::reissue(
                $target,
                $request->user(),
                (string) $request->input('reissue_reason', ''),
                (string) $request->input('reissue_request_id', ''),
                $request->filled('expected_current_certificate_id') ? (int) $request->input('expected_current_certificate_id') : null
            );

            return redirect()
                ->route('stage2a.certificates.show', ['certificate' => $result['current']->id])
                ->with('stage2a_success', "Reissued {$result['previous']->number} (v{$result['previous']->version} -> Superseded) as {$result['current']->number} (v{$result['current']->version}).");
        } catch (\Throwable $e) {
            return back()->with('stage2a_error', $e->getMessage());
        }
    }

    public function revokeCertificate(Request $request, int $certificate): RedirectResponse
    {
        Gate::authorize('certificates.manage');

        $target = Stage2aCertificate::query()->findOrFail($certificate);

        try {
            $revoked = Stage2aCertificateVersioningService::revoke(
                $target,
                $request->user(),
                (string) $request->input('revocation_reason', '')
            );

            return redirect()
                ->route('stage2a.certificates.show', ['certificate' => $revoked->id])
                ->with('stage2a_success', "Certificate {$revoked->number} (v{$revoked->version}) has been permanently revoked.");
        } catch (\Throwable $e) {
            return back()->with('stage2a_error', $e->getMessage());
        }
    }

    public function verifyPublic(string $verificationToken): View
    {
        $cert = Stage2aCertificate::query()
            ->where('verification_token', $verificationToken)
            ->first();

        if (! $cert) {
            return view('public.certificate-verify-not-found', ['token' => $verificationToken]);
        }

        return view('stage2a::verify', Stage2aCertificateVersioningService::publicVerificationPayload($cert));
    }
}
