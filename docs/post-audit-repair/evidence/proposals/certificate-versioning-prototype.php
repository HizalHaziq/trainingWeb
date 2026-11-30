<?php

use App\Enums\CertificateStatus;
use App\Exceptions\BookingException;
use App\Models\AuditLog;
use App\Models\Certificate;
use App\Models\RegistrationParticipant;
use App\Models\TrainingSession;
use App\Models\User;
use App\Services\CertificateEligibilityService;
use App\Services\CertificateNumberService;
use App\Services\CertificatePdfService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/** Test-only proposal: never autoloaded by the application. */
return function (Certificate $expected, User $actor, string $reason, string $requestId): Certificate {
    if (DB::connection()->getDatabaseName() !== 'company_training_stage1_versioning_testing') {
        throw new LogicException('Disposable certificate-versioning proposal database required.');
    }
    Gate::forUser($actor)->authorize('certificates.manage');
    Validator::make(['reason' => $reason, 'request_id' => $requestId], ['reason' => ['required', 'string', 'min:5', 'max:1000'], 'request_id' => ['required', 'uuid']])->validate();

    return DB::transaction(function () use ($expected, $actor, $reason, $requestId): Certificate {
        TrainingSession::whereKey($expected->training_session_id)->lockForUpdate()->firstOrFail();
        $attendee = RegistrationParticipant::whereKey($expected->registration_participant_id)->lockForUpdate()->firstOrFail();
        $replay = Certificate::where('reissue_request_id', $requestId)->first();
        if ($replay) {
            if ($replay->previous_certificate_id !== $expected->id || $replay->reissued_by !== $actor->id || $replay->reissue_reason !== $reason) {
                throw new BookingException('Reissue request identity does not match the original request.');
            }

            return $replay;
        }
        $current = Certificate::where('registration_participant_id', $attendee->id)->where('is_current', true)->lockForUpdate()->sole();
        if ($current->id !== $expected->id) {
            throw new BookingException('A newer certificate version already exists. Review it before another reissue.');
        }
        if (! CertificateEligibilityService::evaluate($attendee, allowReissue: true)['is_eligible']) {
            throw new BookingException('Participant no longer meets the certificate eligibility requirements.');
        }
        $current->forceFill(['is_current' => false, 'status' => CertificateStatus::Revoked, 'revoked_at' => $current->revoked_at ?? now(), 'revoked_by' => $current->revoked_by ?? $actor->id, 'revocation_reason' => $current->revocation_reason ?? 'Superseded by an authorized reissue: '.$reason])->save();
        $new = new Certificate;
        $new->forceFill([
            'registration_participant_id' => $attendee->id, 'training_completion_record_id' => $current->training_completion_record_id,
            'training_session_id' => $current->training_session_id, 'training_id' => $current->training_id,
            'participant_id' => $current->participant_id, 'approved_by' => $actor->id,
            'number' => CertificateNumberService::generateNextNumber(), 'verification_token' => (string) Str::uuid(),
            'status' => CertificateStatus::Valid, 'issued_at' => now(), 'expires_at' => $current->expires_at,
            'previous_certificate_id' => $current->id, 'reissue_reason' => $reason,
            'reissued_by' => $actor->id, 'reissued_at' => now(), 'snapshot' => $current->snapshot,
            'version' => $current->version + 1, 'is_current' => true, 'reissue_request_id' => $requestId,
        ])->save();
        CertificatePdfService::generateAndSave($new);
        AuditLog::create(['user_id' => $actor->id, 'event' => 'certificate.reissued', 'subject_type' => Certificate::class, 'subject_id' => $new->id, 'metadata' => ['previous_id' => $current->id, 'new_id' => $new->id, 'reason' => $reason, 'request_id' => $requestId]]);

        return $new;
    }, 5);
};
