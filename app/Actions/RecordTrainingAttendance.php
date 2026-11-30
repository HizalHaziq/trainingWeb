<?php

namespace App\Actions;

use App\Enums\AttendanceStatus;
use App\Enums\RegistrationStatus;
use App\Exceptions\BookingException;
use App\Models\AttendanceRecord;
use App\Models\Registration;
use App\Models\TrainingSession;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class RecordTrainingAttendance
{
    public function __invoke(
        int $sessionId,
        int $registrationParticipantId,
        AttendanceStatus $status,
        User $actor,
        ?string $reason = null,
    ): void {
        Gate::forUser($actor)->authorize('create', AttendanceRecord::class);

        DB::transaction(function () use ($sessionId, $registrationParticipantId, $status, $actor, $reason): void {
            $session = TrainingSession::query()->lockForUpdate()->findOrFail($sessionId);
            if (! $session->allowsAttendanceRecording()) {
                throw new BookingException('Attendance can only be changed after an unlocked session starts.');
            }

            $registration = Registration::query()
                ->where('training_session_id', $session->id)
                ->whereIn('status', [RegistrationStatus::Confirmed, RegistrationStatus::Completed])
                ->whereHas('registrationParticipants', fn ($query) => $query->whereKey($registrationParticipantId))
                ->lockForUpdate()
                ->firstOrFail();
            $participant = $registration->registrationParticipants()->notWithdrawn()->lockForUpdate()->findOrFail($registrationParticipantId);

            $attendance = $participant->attendance()->firstOrNew([], [
                'training_session_id' => $session->id,
                'recorded_by' => $actor->id,
                'check_in_method' => 'manual',
                'recorded_at' => now(),
            ]);
            if ($attendance->is_locked) {
                throw new BookingException('This attendance record is locked.');
            }

            $previousStatus = $attendance->status;
            if ($previousStatus === $status) {
                return;
            }

            $reason = trim($reason ?? '');
            if ($attendance->exists && $reason === '') {
                throw ValidationException::withMessages(['reason' => 'Enter a reason for changing the attendance status.']);
            }

            $attendance->status = $status;
            $attendance->save();
            $attendance->histories()->create([
                'from_status' => $previousStatus?->value,
                'to_status' => $status->value,
                'reason' => $reason === '' ? null : $reason,
                'changed_by_user_id' => $actor->id,
            ]);
        }, 5);
    }
}
