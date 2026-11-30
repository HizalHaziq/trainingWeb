<?php

namespace App\Actions;

use App\Enums\PaymentStatus;
use App\Enums\SessionStatus;
use App\Models\AuditLog;
use App\Models\TrainingSession;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class UpdateTrainingSessionSchedule
{
    public function completeFollowUp(TrainingSession $session, int $changeId, User $actor, string $notes): void
    {
        Gate::forUser($actor)->authorize('update', $session);
        if (blank($notes) || mb_strlen($notes) > 500) {
            throw ValidationException::withMessages(['notes' => 'Record how the affected bookings were followed up.']);
        }
        DB::transaction(function () use ($session, $changeId, $actor, $notes): void {
            TrainingSession::whereKey($session->id)->lockForUpdate()->firstOrFail();
            $change = AuditLog::pendingScheduleFollowUp()->where('subject_id', $session->id)->whereKey($changeId)->first();
            if (! $change) {
                throw ValidationException::withMessages(['change' => 'This follow-up is no longer pending for the session.']);
            }
            AuditLog::create(['user_id' => $actor->id, 'event' => 'session.follow_up_completed', 'subject_type' => AuditLog::class,
                'subject_id' => $change->id, 'metadata' => ['session_id' => $session->id, 'outcome' => $notes]]);
        }, 5);
    }

    /** @param array<string, mixed> $data */
    public function handle(TrainingSession $expected, array $data, User $actor): TrainingSession
    {
        Gate::forUser($actor)->authorize('update', $expected);

        return DB::transaction(function () use ($expected, $data, $actor): TrainingSession {
            $session = TrainingSession::whereKey($expected->id)->lockForUpdate()->firstOrFail();
            $fields = ['status', 'starts_at', 'ends_at'];
            $before = $session->only($fields);
            if ($session->only($fields) != $expected->only($fields)) {
                throw ValidationException::withMessages(['status' => 'The schedule changed during review. Reload the session before saving.']);
            }
            $session->fill($data);
            $venueChanged = $session->isDirty('venue_id');
            $affected = $session->isDirty(['starts_at', 'ends_at']) || ($session->isDirty('status')
                && in_array($session->status, [SessionStatus::Postponed, SessionStatus::Cancelled], true));
            if ($affected && $session->registrations()->exists() && blank($data['status_note'] ?? null)) {
                throw ValidationException::withMessages(['status_note' => 'Record a reason so staff can follow up with existing bookings.']);
            }
            $session->save();
            if ($affected || $venueChanged) {
                $bookings = $session->registrations()->whereNotIn('status', ['cancelled', 'rejected']);
                if ($affected) {
                    if ($session->status === SessionStatus::Cancelled) {
                        (clone $bookings)->where('resolution_required', false)->whereHas('payments', fn ($payments) => $payments->where('status', PaymentStatus::Succeeded))
                            ->update(['resolution_required' => true, 'resolution_reason' => 'Session cancelled. Finance must review the existing settlement.']);
                    }
                    AuditLog::create([
                        'event' => 'session.schedule_changed', 'user_id' => $actor->id, 'subject_type' => TrainingSession::class, 'subject_id' => $session->id,
                        'metadata' => ['before' => $before, 'after' => $session->only($fields), 'reason' => $data['status_note'] ?? null,
                            'affected_registration_ids' => $bookings->orderBy('id')->pluck('id')->all()],
                    ]);
                }

                $reason = filled($data['status_note'] ?? null)
                    ? (string) $data['status_note']
                    : ($venueChanged ? 'Training session venue updated.' : null);
                DB::afterCommit(fn () => NotificationService::sendSessionCancelledOrPostponed($session->fresh(), $reason));
            }

            return $session;
        }, 5);
    }
}
