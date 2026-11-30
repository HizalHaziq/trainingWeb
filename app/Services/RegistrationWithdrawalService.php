<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Enums\ReservationStatus;
use App\Enums\SessionStatus;
use App\Exceptions\BookingException;
use App\Models\AuditLog;
use App\Models\CompanyCoordinator;
use App\Models\Registration;
use App\Models\RegistrationParticipant;
use App\Models\TrainingSession;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class RegistrationWithdrawalService
{
    public static function request(Registration $registration, int $attendeeId, CompanyCoordinator $coordinator, string $reason): void
    {
        DB::transaction(function () use ($registration, $attendeeId, $coordinator, $reason): void {
            $member = CompanyCoordinator::activeForActor($coordinator->user, $coordinator->company_id);
            abort_unless($member?->role->canRegisterTraining() && $registration->company_id === $member->company_id, 403);
            [$registration, $attendee] = self::lockAttendee($registration, $attendeeId);
            if ($attendee->withdrawal_requested_at && ! $attendee->withdrawal_declined_at) {
                return;
            }

            $attendee->update(['withdrawal_requested_at' => now(), 'withdrawal_reason' => $reason, 'withdrawal_declined_at' => null]);
            self::recordDecision($attendee, $member->user_id, 'requested', $reason);
        }, 5);
    }

    public static function review(Registration $registration, int $attendeeId, User $staff, bool $approve, string $reason): void
    {
        DB::transaction(function () use ($registration, $attendeeId, $staff, $approve, $reason): void {
            Gate::forUser($staff)->authorize('update', $registration);
            [$registration, $attendee] = self::lockAttendee($registration, $attendeeId);

            if (! $attendee->withdrawal_requested_at || $attendee->withdrawal_declined_at) {
                throw new BookingException('There is no pending withdrawal for this participant.');
            }

            if ($approve) {
                $attendee->update(['withdrawn_at' => now()]);
                if ($registration->seat_count === 1) {
                    BookingService::cancel($registration, $staff, 'Last active participant withdrew. '.$reason);
                } else {
                    $remaining = $registration->seat_count - 1;
                    $registration->update(['seat_count' => $remaining]);
                    $registration->seatReservation()->where('status', ReservationStatus::Committed)->first()?->update(['seat_count' => $remaining]);
                }
            } else {
                $attendee->update(['withdrawal_declined_at' => now()]);
            }

            self::recordDecision($attendee, $staff->id, $approve ? 'approved' : 'declined', $reason);
            DB::afterCommit(function () use ($registration, $approve, $attendee): void {
                $email = $registration->companySnapshotAttribute('billing_email');
                if ($email) {
                    NotificationService::sendWorkflowNotice($email, 'Training withdrawal decision',
                        'A withdrawal request for booking '.$registration->reference.' was '.($approve ? 'approved' : 'declined').'. Review the booking in the Company Portal.',
                        route('company.registrations.payment', $registration->reference));
                }
                if ($approve && $attendee->participant?->email) {
                    NotificationService::sendWorkflowNotice($attendee->participant->email, 'Training withdrawal approved',
                        'Your withdrawal from booking '.$registration->reference.' was approved.', route('trainings.index'));
                }
            });
        }, 5);
    }

    /** @return array{Registration, RegistrationParticipant} */
    private static function lockAttendee(Registration $expected, int $attendeeId): array
    {
        $session = TrainingSession::query()->whereKey($expected->training_session_id)->lockForUpdate()->firstOrFail();
        $registration = Registration::query()->whereKey($expected->id)->lockForUpdate()->firstOrFail();
        $attendee = $registration->registrationParticipants()->with('participant')->whereKey($attendeeId)->lockForUpdate()->firstOrFail();
        if ($registration->training_session_id !== $session->id || $registration->sponsorship !== 'company'
            || ! $registration->isConfirmed() || ! $session->starts_at->isFuture()
            || ! in_array($session->status, [SessionStatus::Scheduled, SessionStatus::Open, SessionStatus::Closed], true)
            || $attendee->withdrawn_at || $attendee->certificate()->exists() || $attendee->attendance()->exists()
            || ($registration->total_cents > 0 && ! $registration->payments()->whereIn('status', [PaymentStatus::Succeeded, PaymentStatus::Refunded])->exists())) {
            throw new BookingException('This seat cannot be withdrawn through this workflow. Ask the training team to review the booking.');
        }

        return [$registration, $attendee];
    }

    private static function recordDecision(RegistrationParticipant $attendee, int $actorId, string $decision, string $reason): void
    {
        AuditLog::create([
            'user_id' => $actorId, 'event' => 'registration.withdrawal_'.$decision,
            'subject_type' => RegistrationParticipant::class, 'subject_id' => $attendee->id,
            'metadata' => ['registration_id' => $attendee->registration_id, 'reason' => $reason],
        ]);
    }
}
