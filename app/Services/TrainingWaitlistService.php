<?php

namespace App\Services;

use App\Enums\SessionStatus;
use App\Enums\TrainingStatus;
use App\Exceptions\BookingException;
use App\Models\AuditLog;
use App\Models\CompanyCoordinator;
use App\Models\TrainingSession;
use App\Models\TrainingWaitlistEntry;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class TrainingWaitlistService
{
    public static function join(TrainingSession $session, User $customer, int $quantity, ?CompanyCoordinator $coordinator = null): void
    {
        DB::transaction(function () use ($session, $customer, $quantity, $coordinator): void {
            $companyId = $coordinator?->company_id;
            $eligible = $companyId !== null
                ? CompanyCoordinator::activeForActor($customer, $companyId)?->role->canRegisterTraining()
                : $customer->hasIndividualAccess() && $quantity === 1;
            if (! $eligible || $quantity < 1 || $quantity > CompanyPortalBookingService::participantLimit()) {
                throw new BookingException('You cannot join the waitlist for this quantity.');
            }

            $session = TrainingSession::with('training')->whereKey($session->id)->lockForUpdate()->firstOrFail();
            if (! self::isOpen($session) || $quantity > $session->capacity || $session->availableSeats() >= $quantity) {
                throw new BookingException('This session has room for your booking or is unavailable for this waitlist request.');
            }

            $session->waitlistEntries()->firstOrCreate(
                ['owner_key' => $companyId === null ? 'user:'.$customer->id : 'company:'.$companyId],
                ['user_id' => $customer->id, 'company_id' => $companyId, 'quantity' => $quantity],
            );
        }, 5);
    }

    public static function offer(TrainingWaitlistEntry $entry, User $staff, int $hours): void
    {
        abort_unless($staff->can('sessions.manage'), 403);
        if ($hours < 1 || $hours > 168) {
            throw new BookingException('Choose a validity period between 1 and 168 hours.');
        }

        DB::transaction(function () use ($entry, $staff, $hours): void {
            $session = TrainingSession::with('training')->whereKey($entry->training_session_id)->lockForUpdate()->firstOrFail();
            $entry = $session->waitlistEntries()->with(['user', 'company'])->whereKey($entry->id)->lockForUpdate()->firstOrFail();
            if (! self::isOpen($session) || $session->availableSeats() < $entry->quantity || $entry->offer_expires_at?->isFuture()) {
                throw new BookingException('The full requested group must fit and have no open invitation.');
            }
            if ($entry->company && ! $entry->company->isVerified()) {
                throw new BookingException('The company must be verified.');
            }
            $expiresAt = now()->addHours($hours)->min($session->registration_deadline);
            $entry->update(['offered_at' => now(), 'offer_expires_at' => $expiresAt]);
            AuditLog::create([
                'user_id' => $staff->id, 'event' => 'waitlist.invitation_issued',
                'subject_type' => TrainingWaitlistEntry::class, 'subject_id' => $entry->id,
                'metadata' => ['quantity' => $entry->quantity, 'expires_at' => $expiresAt->toIso8601String()],
            ]);
            DB::afterCommit(fn () => NotificationService::sendWorkflowNotice(
                $entry->company?->billing_email ?: $entry->user->email,
                'Training waitlist invitation',
                'Seats are currently available for '.$session->training->title.'. Use the portal before '.$expiresAt->timezone(config('training.display_timezone'))->format('d M Y, H:i').' MYT. Availability is checked when you book.',
                route($entry->company_id ? 'company.waitlist.invitation' : 'training-waitlist.invitation', $entry),
            ));
        }, 5);
    }

    private static function isOpen(TrainingSession $session): bool
    {
        return $session->training->status === TrainingStatus::Published
            && ! $session->training->published_at?->isFuture()
            && in_array($session->status, [SessionStatus::Open, SessionStatus::Scheduled], true)
            && $session->starts_at->isFuture() && $session->registration_deadline->isFuture();
    }
}
