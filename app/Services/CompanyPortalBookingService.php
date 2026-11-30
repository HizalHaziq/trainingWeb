<?php

namespace App\Services;

use App\Enums\CompanyEmployeeStatus;
use App\Enums\RegistrationStatus;
use App\Enums\ReservationStatus;
use App\Enums\SessionStatus;
use App\Enums\TrainingStatus;
use App\Exceptions\BookingException;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\CompanyCoordinator;
use App\Models\CompanyEmployee;
use App\Models\Registration;
use App\Models\RegistrationParticipant;
use App\Models\RegistrationStatusHistory;
use App\Models\SeatReservation;
use App\Models\TrainingSession;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CompanyPortalBookingService
{
    public static function participantLimit(): int
    {
        return min(20, max(1, (int) config('training.max_company_bulk_participants', 20)));
    }

    /**
     * Register one or more active employees from a company's existing roster into a training session.
     *
     * Reuses:
     * - The verified Company account (no duplicate company rows).
     * - Existing global Participant records (no duplicate participant rows across annual cohorts).
     *
     * Preserves:
     * - Pessimistic seat locking (`lockForUpdate`).
     * - Existing MIROS registration approval rules (`AwaitingApproval`).
     * - Immutable `company_snapshot` and full audit trail.
     *
     * @param  list<int>  $companyEmployeeIds
     *
     * @throws BookingException
     */
    public static function registerEmployees(
        CompanyCoordinator $coordinator,
        TrainingSession $session,
        array $companyEmployeeIds,
        bool $termsAccepted,
        ?string $notes = null,
        ?string $idempotencyKey = null
    ): Registration {
        $coordinator->loadMissing(['company', 'user']);
        $company = $coordinator->company;

        if (! $coordinator->hasActivePortalAccess() || ! $coordinator->role->canRegisterTraining()) {
            throw new BookingException('Your coordinator account is not authorized to register employees for training.');
        }

        if (! $termsAccepted) {
            throw new BookingException('You must accept the training registration terms and conditions before submitting.');
        }

        $uniqueIds = array_values(array_unique(array_filter(
            array_map(fn ($id): int => (int) $id, $companyEmployeeIds),
            fn (int $id): bool => $id > 0
        )));

        $seatCount = count($uniqueIds);
        $maxBulk = self::participantLimit();

        if ($seatCount < 1) {
            throw new BookingException('Select at least one active employee to register.');
        }

        if ($seatCount > $maxBulk) {
            throw new BookingException("A single bulk corporate registration cannot exceed {$maxBulk} employees.");
        }

        if (! Registration::supportsCompanyApproval()) {
            throw new BookingException('Company booking approval is temporarily unavailable. Contact the training team.');
        }

        return DB::transaction(function () use (
            $coordinator,
            $company,
            $session,
            $uniqueIds,
            $seatCount,
            $notes,
            $idempotencyKey
        ): Registration {
            $active = CompanyCoordinator::activeForActor($coordinator->user, $company->id);
            if (! $active?->role->canRegisterTraining()) {
                throw new BookingException('Your coordinator account is not authorized to register employees for training.');
            }

            /** @var TrainingSession $lockedSession */
            $lockedSession = TrainingSession::query()->whereKey($session->id)->lockForUpdate()->firstOrFail();
            $training = $lockedSession->training()->firstOrFail();

            if ($idempotencyKey !== null && $idempotencyKey !== '') {
                $existing = Registration::query()->where('idempotency_key', $idempotencyKey)->first();
                if ($existing) {
                    if ($existing->company_id !== $company->id || $existing->user_id !== $coordinator->user_id
                        || $existing->training_session_id !== $lockedSession->id) {
                        throw new BookingException('This booking request has changed. Reload the form to submit a new booking.');
                    }

                    return $existing;
                }
            }

            if ($training->status !== TrainingStatus::Published || ($training->published_at && $training->published_at->isFuture())) {
                throw new BookingException('This training programme is not open for registration.');
            }

            if (in_array($lockedSession->status, [SessionStatus::Draft, SessionStatus::Closed, SessionStatus::Postponed, SessionStatus::Cancelled, SessionStatus::Completed], true)) {
                throw new BookingException("Registration is unavailable because this session is {$lockedSession->status->value}.");
            }

            if ($lockedSession->registration_deadline->isPast()) {
                throw new BookingException('The registration deadline for this session has passed.');
            }

            if ($lockedSession->starts_at->isPast()) {
                throw new BookingException('This training session has already started.');
            }

            // Strictly validate all selected employees belong to THIS company and are Active
            $employees = CompanyEmployee::query()
                ->with('participant')->withExists('rosterProfileOrigin')
                ->where('company_id', $company->id)
                ->where('status', CompanyEmployeeStatus::Active->value)
                ->whereIn('id', $uniqueIds)
                ->lockForUpdate()
                ->get();

            if ($employees->count() !== $seatCount) {
                throw new BookingException('One or more selected employees are invalid, former employees, or do not belong to your company.');
            }

            if ($employees->contains(fn (CompanyEmployee $employee): bool => ! $employee->hasRosterProfile())) {
                throw new BookingException('Contact MIROS to verify the selected roster records before booking.');
            }

            // Prevent registering the same participant twice into the same session in an active booking
            $participantIds = $employees->pluck('participant_id')->all();
            $alreadyRegistered = RegistrationParticipant::query()->notWithdrawn()
                ->whereIn('participant_id', $participantIds)
                ->whereHas('registration', function ($q) use ($lockedSession): void {
                    $q->where('training_session_id', $lockedSession->id)->occupyingSeats();
                })
                ->with('participant')
                ->first();

            if ($alreadyRegistered !== null) {
                $dupName = 'A selected employee';
                throw new BookingException("{$dupName} already has an active registration for this training session.");
            }

            // Concurrency-protected seat calculation
            $currentlyReserved = (int) $lockedSession->registrations()
                ->occupyingSeats()
                ->lockForUpdate()
                ->pluck('seat_count')
                ->sum();

            $availableSeats = max(0, $lockedSession->capacity - $currentlyReserved);

            if ($seatCount > $availableSeats) {
                throw new BookingException(
                    $availableSeats === 0
                        ? 'This training session is fully booked.'
                        : "Only {$availableSeats} seat(s) remaining for this training session."
                );
            }

            $feePerSeat = $lockedSession->fee_cents ?? $training->promotional_fee_cents ?? $training->fee_cents;
            $totalCents = $feePerSeat * $seatCount;

            $submittedAt = now()->toImmutable();
            $expiresAt = $submittedAt->addHours(max(1, config('training.company_approval_hold_hours', 48)));

            $cleanNotes = filled($notes) ? '[Company Portal Booking Note]: '.trim((string) $notes) : null;

            $registration = Registration::create([
                'reference' => 'REG-'.Str::upper((string) Str::ulid()),
                'idempotency_key' => filled($idempotencyKey) ? $idempotencyKey : null,
                'user_id' => $coordinator->user_id,
                'training_session_id' => $lockedSession->id,
                'company_id' => $company->id,
                'company_snapshot' => $company->toRegistrationSnapshot(),
                'company_approval_required' => true,
                'sponsorship' => 'company',
                'status' => RegistrationStatus::AwaitingApproval,
                'seat_count' => $seatCount,
                'total_cents' => $totalCents,
                'currency' => 'MYR',
                'terms_version' => '1.0',
                'terms_accepted_at' => now(),
                'reservation_expires_at' => $expiresAt,
                'submitted_at' => $submittedAt,
                'admin_notes' => $cleanNotes,
            ]);

            SeatReservation::create([
                'registration_id' => $registration->id,
                'training_session_id' => $lockedSession->id,
                'seat_count' => $seatCount,
                'status' => ReservationStatus::Held,
                'expires_at' => $expiresAt,
                'committed_at' => null,
            ]);

            RegistrationStatusHistory::create([
                'registration_id' => $registration->id,
                'from_status' => null,
                'to_status' => RegistrationStatus::AwaitingApproval->value,
                'reason' => "Corporate roster registration submitted via Company Portal by {$coordinator->user->name}",
                'changed_by' => $coordinator->user_id,
            ]);

            // Reuse existing global Participant records — do NOT create duplicate participants!
            foreach ($employees as $employee) {
                RegistrationParticipant::create([
                    'registration_id' => $registration->id,
                    'participant_id' => $employee->participant_id,
                    'fee_cents' => $feePerSeat,
                ]);
            }

            AuditLog::create([
                'user_id' => $coordinator->user_id,
                'event' => 'company_portal.registration_submitted',
                'subject_type' => Registration::class,
                'subject_id' => $registration->id,
                'metadata' => [
                    'reference' => $registration->reference,
                    'company_id' => $company->id,
                    'company_name' => $company->name,
                    'session_id' => $lockedSession->id,
                    'seat_count' => $seatCount,
                    'total_cents' => $totalCents,
                    'employee_ids' => $uniqueIds,
                    'participant_ids' => $participantIds,
                ],
            ]);

            DB::afterCommit(function () use ($registration): void {
                NotificationService::sendRegistrationReceived($registration);
                $approvers = CompanyCoordinator::approved()->where('company_id', $registration->company_id)
                    ->whereHas('user', fn ($query) => $query->where('is_active', true))
                    ->with('user')->get()->filter(fn (CompanyCoordinator $member): bool => $member->canApproveBooking($registration));
                foreach ($approvers as $approver) {
                    NotificationService::sendWorkflowNotice(
                        $approver->user->email,
                        'Company booking approval requested',
                        'Booking '.$registration->reference.' is waiting for company approval.',
                        route('company.registrations.payment', $registration->reference),
                    );
                }
            });

            return $registration->fresh(['session.training', 'registrationParticipants.participant']);
        }, 5);
    }

    /**
     * Perform an authorized corporate employee substitution on an active sponsored registration.
     *
     * Policy-gated behind `config('training.employee_substitution_enabled')` (disabled by default
     * until MIROS approves the substitution cutoff and verification rules).
     *
     * @throws BookingException
     */
    public static function substituteEmployee(
        CompanyCoordinator $coordinator,
        Registration $registration,
        int $outgoingEmployeeId,
        int $incomingEmployeeId,
        string $reason
    ): RegistrationParticipant {
        if (! config('training.employee_substitution_enabled')) {
            throw new BookingException('Employee substitution awaits MIROS policy activation. Contact the Training Secretariat with your booking reference.');
        }

        $cleanReason = trim($reason);
        if ($cleanReason === '' || mb_strlen($cleanReason) > 500) {
            throw new BookingException('Provide a reason for the employee substitution (up to 500 characters).');
        }

        if ($outgoingEmployeeId <= 0 || $incomingEmployeeId <= 0 || $outgoingEmployeeId === $incomingEmployeeId) {
            throw new BookingException('Select distinct outgoing and replacement employees from your active company roster.');
        }

        return DB::transaction(function () use ($coordinator, $registration, $outgoingEmployeeId, $incomingEmployeeId, $cleanReason): RegistrationParticipant {
            $company = Company::whereKey($coordinator->company_id)->lockForUpdate()->firstOrFail();
            $activeCoordinator = CompanyCoordinator::activeForActor($coordinator->user, $company->id);
            if (! $activeCoordinator?->role->canRegisterTraining()) {
                throw new BookingException('Your coordinator account is not authorized to modify training registrations.');
            }

            /** @var TrainingSession $lockedSession */
            $lockedSession = TrainingSession::query()->whereKey($registration->training_session_id)->lockForUpdate()->firstOrFail();

            /** @var Registration $lockedRegistration */
            $lockedRegistration = Registration::query()
                ->whereKey($registration->id)
                ->where('company_id', $company->id)
                ->where('sponsorship', 'company')
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($lockedRegistration->status, [
                RegistrationStatus::Pending,
                RegistrationStatus::AwaitingApproval,
                RegistrationStatus::AwaitingPayment,
                RegistrationStatus::Confirmed,
            ], true) || $lockedRegistration->requiresResolution()) {
                throw new BookingException('Employee substitution is not permitted for registrations in this status.');
            }

            $cutoffHours = max(0, (int) config('training.employee_substitution_cutoff_hours', 48));
            if (! in_array($lockedSession->status, [SessionStatus::Open, SessionStatus::Scheduled, SessionStatus::Closed], true)
                || now()->addHours($cutoffHours)->gt($lockedSession->starts_at)) {
                throw new BookingException('The substitution cutoff window for this training session has passed. Contact the Training Secretariat.');
            }

            $rosterPair = CompanyEmployee::query()
                ->with('participant')
                ->withExists('rosterProfileOrigin')
                ->where('company_id', $company->id)
                ->whereIn('id', [$outgoingEmployeeId, $incomingEmployeeId])
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $outgoing = $rosterPair->get($outgoingEmployeeId);
            $incoming = $rosterPair->get($incomingEmployeeId);

            if (! $outgoing || ! $incoming || ! $incoming->isActive() || ! $incoming->hasRosterProfile()) {
                throw new BookingException('Both employees must belong to your company, and the replacement employee must have an active verified roster profile.');
            }

            /** @var ?RegistrationParticipant $regParticipant */
            $regParticipant = RegistrationParticipant::query()->notWithdrawn()
                ->with(['completionRecord', 'certificate'])
                ->where('registration_id', $lockedRegistration->id)
                ->where('participant_id', $outgoing->participant_id)
                ->lockForUpdate()
                ->first();

            if (! $regParticipant) {
                throw new BookingException('The selected outgoing employee is not part of this registration.');
            }

            if ($regParticipant->certificate !== null || $regParticipant->completionRecord !== null) {
                throw new BookingException('Cannot substitute a participant after completion review or certificate issuance has started.');
            }

            $alreadyEnrolled = RegistrationParticipant::query()->notWithdrawn()
                ->where('participant_id', $incoming->participant_id)
                ->whereHas('registration', function ($q) use ($lockedSession): void {
                    $q->where('training_session_id', $lockedSession->id)
                        ->whereNotIn('status', [RegistrationStatus::Cancelled->value, RegistrationStatus::Rejected->value]);
                })
                ->lockForUpdate()
                ->exists();

            if ($alreadyEnrolled) {
                throw new BookingException('The replacement employee already has an active registration for this training session.');
            }

            $originalParticipantId = (int) $regParticipant->participant_id;
            $regParticipant->update(['participant_id' => $incoming->participant_id]);

            RegistrationStatusHistory::create([
                'registration_id' => $lockedRegistration->id,
                'from_status' => $lockedRegistration->status->value,
                'to_status' => $lockedRegistration->status->value,
                'reason' => "Authorized participant substitution recorded ({$cleanReason})",
                'changed_by' => $activeCoordinator->user_id,
            ]);

            AuditLog::create([
                'user_id' => $activeCoordinator->user_id,
                'event' => 'registration.employee_substituted',
                'subject_type' => Registration::class,
                'subject_id' => $lockedRegistration->id,
                'metadata' => [
                    'reference' => $lockedRegistration->reference,
                    'company_id' => $company->id,
                    'registration_participant_id' => $regParticipant->id,
                    'outgoing_employee_id' => $outgoing->id,
                    'outgoing_participant_id' => $originalParticipantId,
                    'incoming_employee_id' => $incoming->id,
                    'incoming_participant_id' => $incoming->participant_id,
                    'seat_count_preserved' => $lockedRegistration->seat_count,
                    'reason' => $cleanReason,
                ],
            ]);

            return $regParticipant->fresh(['participant', 'registration']);
        }, 5);
    }
}
