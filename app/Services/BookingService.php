<?php

namespace App\Services;

use App\Enums\CompanyVerificationStatus;
use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Enums\ReservationStatus;
use App\Enums\SessionStatus;
use App\Enums\StaffRole;
use App\Enums\TrainingStatus;
use App\Exceptions\BookingException;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\CompanyCoordinator;
use App\Models\Participant;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\RegistrationParticipant;
use App\Models\RegistrationStatusHistory;
use App\Models\SeatReservation;
use App\Models\TrainingSession;
use App\Models\User;
use App\Services\Payment\CompanyInvoiceService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class BookingService
{
    /**
     * @param  array{
     *     session_id: int,
     *     sponsorship: 'self'|'company',
     *     participants: array<int, array{full_name: string, email: string, phone?: ?string, job_title?: ?string, id_number?: ?string}>,
     *     company_id?: int|string|null,
     *     company_mode?: 'existing'|'new'|'legacy'|null,
     *     allow_pending_company_link?: bool,
     *     company?: ?array{name: string, registration_number?: ?string, billing_email?: ?string, billing_address?: ?string, phone?: ?string, contact_person?: ?string, verification_notes?: ?string},
     *     idempotency_key?: ?string,
     *     terms_accepted: bool,
     * }  $data
     */
    public static function book(array $data): Registration
    {
        $idempotencyKey = $data['idempotency_key'] ?? null;

        // Idempotency check: if key already exists, return existing registration without re-booking
        if ($idempotencyKey !== null) {
            $existing = Registration::where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                return $existing;
            }
        }

        if (empty($data['terms_accepted'])) {
            throw new BookingException('You must accept the terms and conditions to proceed with registration.');
        }

        $participants = $data['participants'] ?? [];
        $seatCount = count($participants);
        $maxSeats = ($data['sponsorship'] ?? 'self') === 'company'
            ? CompanyPortalBookingService::participantLimit()
            : (int) config('training.max_group_participants', 10);

        if ($seatCount < 1) {
            throw new BookingException('At least one participant is required for registration.');
        }

        if ($seatCount > $maxSeats) {
            throw new BookingException("A single registration cannot exceed {$maxSeats} participants.");
        }

        // Check for duplicate participant emails within this submission
        $emails = array_map(fn ($p) => strtolower(trim($p['email'] ?? '')), $participants);
        if (count($emails) !== count(array_unique($emails))) {
            throw new BookingException('Each participant in a group registration must have a distinct email address.');
        }

        $sessionId = (int) $data['session_id'];

        return DB::transaction(function () use ($sessionId, $data, $participants, $seatCount, $idempotencyKey) {
            // Lock session row for update to prevent concurrent overbooking
            /** @var TrainingSession $session */
            $session = TrainingSession::where('id', $sessionId)->lockForUpdate()->firstOrFail();
            if ($idempotencyKey !== null && ($existing = Registration::where('idempotency_key', $idempotencyKey)->first())) {
                return $existing;
            }

            $training = $session->training()->firstOrFail();

            if ($training->status !== TrainingStatus::Published || ($training->published_at && $training->published_at->isFuture())) {
                throw new BookingException('This training programme is not published.');
            }

            if (in_array($session->status, [SessionStatus::Draft, SessionStatus::Closed, SessionStatus::Postponed, SessionStatus::Cancelled, SessionStatus::Completed], true)) {
                throw new BookingException("Registration is unavailable because this session is {$session->status->value}.");
            }

            if ($session->registration_deadline->isPast()) {
                throw new BookingException('The registration deadline for this session has passed.');
            }

            if ($session->starts_at->isPast()) {
                throw new BookingException('This session has already started.');
            }

            // Calculate active reserved seats inside the locked transaction
            $currentlyReserved = (int) $session->registrations()->occupyingSeats()->lockForUpdate()->pluck('seat_count')->sum();

            $availableSeats = max(0, $session->capacity - $currentlyReserved);

            if ($seatCount > $availableSeats) {
                throw new BookingException(
                    $availableSeats === 0
                        ? 'This session is fully booked.'
                        : "Only {$availableSeats} seat(s) remaining for this session."
                );
            }

            // Recalculate fees server-side
            $feePerSeat = $session->fee_cents ?? $training->promotional_fee_cents ?? $training->fee_cents;
            $totalCents = $feePerSeat * $seatCount;

            // Resolve primary registrant user
            $primaryParticipant = $participants[0];
            $primaryEmail = strtolower(trim($primaryParticipant['email']));
            $primaryName = trim($primaryParticipant['full_name']);

            $individual = auth('individual')->user();
            if (($data['sponsorship'] ?? 'self') === 'self' && $individual?->hasIndividualAccess()
                && $individual->email !== $primaryEmail) {
                throw new BookingException('Use your account email for the first participant or sign out to make a guest booking.');
            }
            $isIndividualAccountBooking = ($data['sponsorship'] ?? 'self') === 'self' && $individual?->hasIndividualAccess();
            $user = $isIndividualAccountBooking ? $individual : auth()->user();
            if (! $user) {
                $user = User::firstOrCreate(
                    ['email' => $primaryEmail],
                    [
                        'name' => $primaryName,
                        'password' => Hash::make(Str::random(40)),
                        'is_active' => true,
                        'email_verified_at' => null,
                    ]
                );
                if ($user->wasRecentlyCreated) {
                    $user->assignRole(StaffRole::Participant);
                }
            }

            // Handle Sponsorship & Company
            $company = null;
            $companyId = null;
            $companySelectionSource = null;
            $sponsorship = $data['sponsorship'] ?? 'self';

            if ($sponsorship === 'company') {
                [$company, $companySelectionSource] = self::resolveSponsoringCompany($data, $user);
                $companyId = $company->id;
            }

            // Determine status and hold expiry
            $initialStatus = match (true) {
                $sponsorship === 'company' => RegistrationStatus::AwaitingApproval,
                $totalCents === 0 => RegistrationStatus::Confirmed,
                default => RegistrationStatus::AwaitingPayment,
            };

            $submittedAt = now()->toImmutable();
            $sponsoredCutover = Registration::companyApprovalExpiryFrom();
            $expiresAt = match ($initialStatus) {
                RegistrationStatus::Confirmed => null,
                RegistrationStatus::AwaitingApproval => $sponsoredCutover !== null && $submittedAt->gte($sponsoredCutover)
                    ? $submittedAt->addHours(max(1, config('training.company_approval_hold_hours', 48)))
                    : null,
                default => $submittedAt->addMinutes(config('training.seat_hold_duration_minutes', 15)),
            };

            $verificationNotes = trim((string) ($data['company']['verification_notes'] ?? ''));
            $adminNotes = $verificationNotes !== ''
                ? '[Submitter Company Verification Note]: '.$verificationNotes
                : null;

            // Create Registration record
            $registration = Registration::create([
                'reference' => 'REG-'.Str::upper((string) Str::ulid()),
                'idempotency_key' => $idempotencyKey,
                'user_id' => $user->id,
                'training_session_id' => $session->id,
                'company_id' => $companyId,
                'company_snapshot' => $company?->toRegistrationSnapshot(),
                'sponsorship' => $sponsorship,
                'status' => $initialStatus,
                'seat_count' => $seatCount,
                'total_cents' => $totalCents,
                'currency' => 'MYR',
                'terms_version' => '1.0',
                'terms_accepted_at' => now(),
                'reservation_expires_at' => $expiresAt,
                'submitted_at' => $submittedAt,
                'admin_notes' => $adminNotes,
            ]);

            // Create SeatReservation record
            $reservationStatus = $initialStatus === RegistrationStatus::Confirmed
                ? ReservationStatus::Committed
                : ReservationStatus::Held;

            SeatReservation::create([
                'registration_id' => $registration->id,
                'training_session_id' => $session->id,
                'seat_count' => $seatCount,
                'status' => $reservationStatus,
                'expires_at' => $expiresAt,
                'committed_at' => $initialStatus === RegistrationStatus::Confirmed ? now() : null,
            ]);

            // Create Status History
            RegistrationStatusHistory::create([
                'registration_id' => $registration->id,
                'from_status' => null,
                'to_status' => $initialStatus->value,
                'reason' => 'Application submitted',
                'changed_by' => auth()->id(),
            ]);

            /**
             * Submitted profiles belong to this booking. An email match does not
             * authorize reading, linking or overwriting a protected participant profile.
             */
            foreach ($participants as $p) {
                $pEmail = strtolower(trim($p['email']));
                $pName = trim($p['full_name']);

                $participant = Participant::create([
                    'email' => $pEmail,
                    'full_name' => $pName,
                    'phone' => ! empty($p['phone']) ? trim($p['phone']) : null,
                    'job_title' => ! empty($p['job_title']) ? trim($p['job_title']) : null,
                    'id_number' => ! empty($p['id_number']) ? trim($p['id_number']) : null,
                    'company_id' => $companyId,
                ]);

                RegistrationParticipant::create([
                    'registration_id' => $registration->id,
                    'participant_id' => $participant->id,
                    'fee_cents' => $feePerSeat,
                ]);
            }

            // Create Payment record if fee > 0
            if ($totalCents > 0) {
                Payment::create([
                    'reference' => 'PAY-'.Str::upper((string) Str::ulid()),
                    'registration_id' => $registration->id,
                    'provider' => $isIndividualAccountBooking ? 'stripe' : 'simulated',
                    'environment' => $isIndividualAccountBooking ? 'test' : 'local',
                    'metadata' => $isIndividualAccountBooking ? ['individual_checkout' => true] : null,
                    'amount_cents' => $totalCents,
                    'currency' => 'MYR',
                    'status' => PaymentStatus::Pending,
                ]);
            }

            // Audit log
            AuditLog::create([
                'user_id' => auth()->id(),
                'event' => 'registration.created',
                'subject_type' => Registration::class,
                'subject_id' => $registration->id,
                'metadata' => [
                    'reference' => $registration->reference,
                    'seat_count' => $seatCount,
                    'total_cents' => $totalCents,
                    'sponsorship' => $sponsorship,
                    'company_id' => $companyId,
                    'company_selection_source' => $companySelectionSource,
                    'status' => $initialStatus->value,
                ],
            ]);

            // Dispatch emails after commit
            DB::afterCommit(function () use ($registration) {
                NotificationService::sendRegistrationReceived($registration);
                if ($registration->status === RegistrationStatus::AwaitingPayment) {
                    NotificationService::sendPendingPaymentInstructions($registration);
                } elseif ($registration->status === RegistrationStatus::Confirmed) {
                    NotificationService::sendRegistrationConfirmed($registration);
                }
            });

            return $registration;
        }, 5);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{0: Company, 1: string}
     *
     * @throws BookingException
     */
    private static function resolveSponsoringCompany(array $data, User $user): array
    {
        $hasCompanyId = array_key_exists('company_id', $data)
            && $data['company_id'] !== null
            && $data['company_id'] !== '';

        if ($hasCompanyId) {
            $companyId = filter_var($data['company_id'], FILTER_VALIDATE_INT);
            if ($companyId === false || $companyId <= 0) {
                throw new BookingException('The selected sponsoring company ID is invalid.');
            }

            $company = Company::query()->find($companyId);
            if (! $company) {
                throw new BookingException('The selected sponsoring company could not be found.');
            }

            if (! $company->isVerified()) {
                throw new BookingException('The selected organization is not verified for public registration selection.');
            }

            AuditLog::create([
                'user_id' => auth()->id() ?? $user->id,
                'event' => 'company.selected_for_registration',
                'subject_type' => Company::class,
                'subject_id' => $company->id,
                'metadata' => [
                    'company_name' => $company->name,
                    'verification_status' => $company->resolvedVerificationStatus()->value,
                ],
            ]);

            return [$company, 'existing_verified'];
        }

        $compData = $data['company'] ?? [];
        if (empty($compData['name']) || trim((string) $compData['name']) === '') {
            throw new BookingException('Company name is required for company-sponsored registration.');
        }

        $companyName = trim((string) $compData['name']);
        $regNumber = ! empty($compData['registration_number']) ? trim((string) $compData['registration_number']) : null;
        $companyMode = (string) ($data['company_mode'] ?? 'legacy');

        if ($companyMode === 'new') {
            $duplicate = CompanyDirectoryService::detectDuplicates($compData);

            if ($duplicate['type'] === 'strong') {
                $matched = $duplicate['matched_company'];
                $allowPendingLink = (bool) ($data['allow_pending_company_link'] ?? false);

                if ($matched !== null && $matched->isPendingVerification() && $allowPendingLink) {
                    AuditLog::create([
                        'user_id' => auth()->id() ?? $user->id,
                        'event' => 'company.linked_to_pending_proposal',
                        'subject_type' => Company::class,
                        'subject_id' => $matched->id,
                        'metadata' => [
                            'company_name' => $matched->name,
                            'reason_code' => $duplicate['reason_code'],
                        ],
                    ]);

                    return [$matched, 'linked_pending_proposal'];
                }

                throw new BookingException(
                    $duplicate['message'] ?? 'This organization already exists in the MIROS directory. Please select the existing company.'
                );
            }

            try {
                $company = Company::create([
                    'name' => $companyName,
                    'registration_number' => $regNumber,
                    'verification_status' => CompanyVerificationStatus::PendingVerification,
                    'submission_source' => 'public_registration',
                    'billing_email' => ! empty($compData['billing_email']) ? trim((string) $compData['billing_email']) : null,
                    'billing_address' => $compData['billing_address'] ?? null,
                    'phone' => $compData['phone'] ?? null,
                    'contact_person' => $compData['contact_person'] ?? null,
                    'duplicate_review_flag' => $duplicate['type'] === 'possible',
                    'duplicate_of_company_id' => $duplicate['matched_company']?->id,
                    'duplicate_review_notes' => $duplicate['staff_notes'],
                ]);
            } catch (UniqueConstraintViolationException) {
                $concurrent = CompanyDirectoryService::detectDuplicates($compData);
                $matchedConcurrent = $concurrent['matched_company'];

                if ($matchedConcurrent !== null && $matchedConcurrent->isPendingVerification()) {
                    return [$matchedConcurrent, 'concurrent_pending_recovery'];
                }

                throw new BookingException(
                    $concurrent['message'] ?? 'This organization was just submitted by another request. Please select the existing organization.'
                );
            }

            AuditLog::create([
                'user_id' => auth()->id() ?? $user->id,
                'event' => 'company.submitted_pending_verification',
                'subject_type' => Company::class,
                'subject_id' => $company->id,
                'metadata' => [
                    'company_name' => $company->name,
                    'registration_number' => $company->registration_number,
                    'duplicate_review_flag' => (bool) $company->duplicate_review_flag,
                    'duplicate_of_company_id' => $company->duplicate_of_company_id,
                    'duplicate_reason' => $duplicate['reason_code'],
                ],
            ]);

            return [$company, 'new_pending_verification'];
        }

        if ($regNumber) {
            $company = Company::firstOrCreate(
                ['registration_number' => $regNumber],
                [
                    'name' => $companyName,
                    'billing_email' => ! empty($compData['billing_email']) ? trim((string) $compData['billing_email']) : null,
                    'billing_address' => $compData['billing_address'] ?? null,
                    'phone' => $compData['phone'] ?? null,
                    'contact_person' => $compData['contact_person'] ?? null,
                ]
            );
        } else {
            $company = Company::create([
                'name' => $companyName,
                'billing_email' => ! empty($compData['billing_email']) ? trim((string) $compData['billing_email']) : null,
                'billing_address' => $compData['billing_address'] ?? null,
                'phone' => $compData['phone'] ?? null,
                'contact_person' => $compData['contact_person'] ?? null,
            ]);
        }

        return [$company, 'direct_service'];
    }

    public static function approve(Registration $registration, User $staff, ?string $notes = null, ?RegistrationStatus $reviewedStatus = null, ?CompanyCoordinator $companyApprover = null): Registration
    {
        return DB::transaction(function () use ($registration, $staff, $notes, $reviewedStatus, $companyApprover) {
            $approver = $companyApprover ? CompanyCoordinator::activeForActor($staff, $companyApprover->company_id) : null;
            [$session, $registration] = self::lockRegistration($registration, rejectStale: true, reviewedStatus: $reviewedStatus);

            if ($registration->requiresCompanyApproval() || $companyApprover) {
                self::assertCompanyDecisionAllowed($registration, $approver);
            }

            if (! in_array($registration->status, [RegistrationStatus::Pending, RegistrationStatus::AwaitingApproval], true)) {
                throw new BookingException("Registration {$registration->reference} cannot be approved from its current status ({$registration->status->value}).");
            }

            if (! in_array($session->status, [SessionStatus::Open, SessionStatus::Scheduled, SessionStatus::Closed], true) || ! $session->starts_at->isFuture()) {
                throw new BookingException('This session is unavailable for registration approval. Review the schedule first.');
            }

            if ($registration->company && ! $registration->company->isVerified()) {
                throw new BookingException(
                    "Cannot approve registration {$registration->reference} while its sponsoring organization ({$registration->company->name}) is {$registration->company->resolvedVerificationStatus()->label()}."
                );
            }

            if ($registration->companyApprovalHoldExpiresAt()?->lte(now())) {
                throw new BookingException('The company approval hold has expired. Ask the participant to submit a new registration.');
            }

            $otherReserved = (int) $session->registrations()->whereKeyNot($registration->id)->occupyingSeats()->lockForUpdate()->pluck('seat_count')->sum();

            if ($otherReserved + $registration->seat_count > $session->capacity) {
                throw new BookingException('Approving this registration would exceed the session capacity.');
            }

            $fromStatus = $registration->status->value;

            $paid = $registration->payments()->where('status', PaymentStatus::Succeeded)
                ->where('currency', $registration->currency)
                ->where('paid_amount_cents', $registration->total_cents)->exists();
            $toStatus = $registration->total_cents === 0 || ($paid && ! $registration->requiresResolution())
                ? RegistrationStatus::Confirmed
                : RegistrationStatus::AwaitingPayment;

            $holdExpires = $toStatus === RegistrationStatus::Confirmed
                ? null
                : now()->addMinutes(config('training.seat_hold_duration_minutes', 15));

            $registration->update([
                'status' => $toStatus,
                'reservation_expires_at' => $holdExpires,
                'admin_notes' => $companyApprover ? $registration->admin_notes : ($notes ?? $registration->admin_notes),
            ]);

            if ($companyApprover) {
                CompanyInvoiceService::issue($registration);
            }

            // Update seat reservation
            SeatReservation::updateOrCreate(
                ['registration_id' => $registration->id],
                [
                    'training_session_id' => $session->id,
                    'seat_count' => $registration->seat_count,
                    'status' => $toStatus === RegistrationStatus::Confirmed ? ReservationStatus::Committed : ReservationStatus::Held,
                    'expires_at' => $holdExpires,
                    'committed_at' => $toStatus === RegistrationStatus::Confirmed ? now() : null,
                ]
            );

            // Record status history
            RegistrationStatusHistory::create([
                'registration_id' => $registration->id,
                'from_status' => $fromStatus,
                'to_status' => $toStatus->value,
                'reason' => ($companyApprover ? 'Approved by company' : 'Approved by staff').($notes ? ": {$notes}" : ''),
                'changed_by' => $staff->id,
            ]);

            // Audit log
            AuditLog::create([
                'user_id' => $staff->id,
                'event' => $companyApprover ? 'company_portal.registration_approved' : 'registration.approved',
                'subject_type' => Registration::class,
                'subject_id' => $registration->id,
                'metadata' => [
                    'reference' => $registration->reference,
                    'from' => $fromStatus,
                    'to' => $toStatus->value,
                    'notes' => $notes,
                ],
            ]);

            DB::afterCommit(function () use ($registration, $toStatus) {
                if ($registration->requiresCompanyApproval()) {
                    $email = $registration->companySnapshotAttribute('billing_email');
                    if ($email) {
                        NotificationService::sendWorkflowNotice(
                            $email,
                            'Company booking invoice available',
                            'Your company approved booking '.$registration->reference.'. View the invoice in the Company Portal.',
                            route('company.registrations.payment', $registration->reference),
                        );
                    }
                }
                if ($toStatus === RegistrationStatus::Confirmed) {
                    NotificationService::sendRegistrationConfirmed($registration);
                } elseif (! $registration->requiresCompanyApproval()) {
                    NotificationService::sendPendingPaymentInstructions($registration);
                }
            });

            return $registration;
        }, 5);
    }

    public static function reject(Registration $registration, User $staff, string $reason, ?RegistrationStatus $reviewedStatus = null, ?CompanyCoordinator $companyApprover = null): Registration
    {
        return DB::transaction(function () use ($registration, $staff, $reason, $reviewedStatus, $companyApprover) {
            $approver = $companyApprover ? CompanyCoordinator::activeForActor($staff, $companyApprover->company_id) : null;
            [$session, $registration] = self::lockRegistration($registration, rejectStale: true, reviewedStatus: $reviewedStatus);

            if ($companyApprover) {
                self::assertCompanyDecisionAllowed($registration, $approver);
            }

            if (in_array($registration->status, [RegistrationStatus::Rejected, RegistrationStatus::Cancelled, RegistrationStatus::Completed], true)) {
                throw new BookingException("Registration {$registration->reference} cannot be rejected because it is already {$registration->status->value}.");
            }

            $fromStatus = $registration->status->value;

            $registration->update([
                'status' => RegistrationStatus::Rejected,
                'rejection_reason' => $reason,
                'reservation_expires_at' => null,
            ]);

            CompanyInvoiceService::void($registration);

            // Release seat reservation
            SeatReservation::where('registration_id', $registration->id)->update([
                'status' => ReservationStatus::Released,
                'released_at' => now(),
                'release_reason' => $reason,
            ]);

            // Cancel any pending payment
            Payment::where('registration_id', $registration->id)
                ->where('status', PaymentStatus::Pending)
                ->update(['status' => PaymentStatus::Cancelled]);

            // Record status history
            RegistrationStatusHistory::create([
                'registration_id' => $registration->id,
                'from_status' => $fromStatus,
                'to_status' => RegistrationStatus::Rejected->value,
                'reason' => $reason,
                'changed_by' => $staff->id,
            ]);

            // Audit log
            AuditLog::create([
                'user_id' => $staff->id,
                'event' => $companyApprover ? 'company_portal.registration_rejected' : 'registration.rejected',
                'subject_type' => Registration::class,
                'subject_id' => $registration->id,
                'metadata' => [
                    'reference' => $registration->reference,
                    'from' => $fromStatus,
                    'to' => RegistrationStatus::Rejected->value,
                    'reason' => $reason,
                ],
            ]);

            DB::afterCommit(function () use ($registration, $reason) {
                NotificationService::sendRegistrationRejected($registration, $reason);
            });

            return $registration;
        }, 5);
    }

    public static function cancel(Registration $registration, ?User $staff, string $reason, ?RegistrationStatus $reviewedStatus = null): Registration
    {
        return DB::transaction(function () use ($registration, $staff, $reason, $reviewedStatus) {
            [$session, $registration] = self::lockRegistration($registration, rejectStale: true, reviewedStatus: $reviewedStatus);

            if (in_array($registration->status, [RegistrationStatus::Cancelled, RegistrationStatus::Rejected, RegistrationStatus::Completed], true)) {
                throw new BookingException("Registration {$registration->reference} cannot be cancelled because it is already {$registration->status->value}.");
            }

            $fromStatus = $registration->status->value;

            $registration->update([
                'status' => RegistrationStatus::Cancelled,
                'cancellation_reason' => $reason,
                'reservation_expires_at' => null,
            ]);

            CompanyInvoiceService::void($registration);

            // Release seat reservation
            SeatReservation::where('registration_id', $registration->id)->update([
                'status' => ReservationStatus::Released,
                'released_at' => now(),
                'release_reason' => $reason,
            ]);

            // Cancel any pending payment
            Payment::where('registration_id', $registration->id)
                ->where('status', PaymentStatus::Pending)
                ->update(['status' => PaymentStatus::Cancelled]);

            // Record status history
            RegistrationStatusHistory::create([
                'registration_id' => $registration->id,
                'from_status' => $fromStatus,
                'to_status' => RegistrationStatus::Cancelled->value,
                'reason' => $reason,
                'changed_by' => $staff?->id,
            ]);

            // Audit log
            AuditLog::create([
                'user_id' => $staff?->id,
                'event' => 'registration.cancelled',
                'subject_type' => Registration::class,
                'subject_id' => $registration->id,
                'metadata' => [
                    'reference' => $registration->reference,
                    'from' => $fromStatus,
                    'to' => RegistrationStatus::Cancelled->value,
                    'reason' => $reason,
                ],
            ]);

            DB::afterCommit(function () use ($registration, $reason) {
                NotificationService::sendRegistrationCancelled($registration, $reason);
            });

            return $registration;
        }, 5);
    }

    public static function expireHeldReservations(): int
    {
        $expiredRegistrations = Registration::withExpiredHold()->lazyById();

        $count = 0;

        foreach ($expiredRegistrations as $registration) {
            $expired = DB::transaction(function () use ($registration): bool {
                TrainingSession::whereKey($registration->training_session_id)->lockForUpdate()->firstOrFail();
                $reg = Registration::withExpiredHold()->whereKey($registration->id)->lockForUpdate()->first();
                if (! $reg || $reg->requiresResolution() || $reg->payments()
                    ->whereIn('status', [PaymentStatus::Succeeded, PaymentStatus::Refunded])->exists()) {
                    return false;
                }

                $fromStatus = $reg->status->value;

                $reg->update([
                    'status' => RegistrationStatus::Cancelled,
                    'cancellation_reason' => 'Seat reservation hold expired.',
                    'reservation_expires_at' => null,
                ]);
                CompanyInvoiceService::void($reg);

                SeatReservation::where('registration_id', $reg->id)->where('status', ReservationStatus::Held)->update([
                    'status' => ReservationStatus::Expired,
                    'released_at' => now(),
                    'release_reason' => 'Reservation hold expired',
                ]);

                Payment::where('registration_id', $reg->id)
                    ->where('status', PaymentStatus::Pending)
                    ->update(['status' => PaymentStatus::Cancelled]);

                RegistrationStatusHistory::create([
                    'registration_id' => $reg->id,
                    'from_status' => $fromStatus,
                    'to_status' => RegistrationStatus::Cancelled->value,
                    'reason' => 'Hold duration expired',
                ]);

                AuditLog::create([
                    'user_id' => null,
                    'event' => 'reservation.expired',
                    'subject_type' => Registration::class,
                    'subject_id' => $reg->id,
                    'metadata' => [
                        'reference' => $reg->reference,
                        'seat_count' => $reg->seat_count,
                    ],
                ]);

                return true;
            }, 5);

            $count += (int) $expired;
        }

        return $count;
    }

    public static function simulatePayment(Registration $registration, ?User $staff = null): Registration
    {
        if (app()->isProduction()) {
            throw new BookingException('Simulated payments are disabled in production environments.');
        }

        return DB::transaction(function () use ($registration, $staff) {
            [$session, $registration] = self::lockRegistration($registration, rejectStale: false);

            if ($registration->requiresCompanyApproval()) {
                throw new BookingException('This corporate booking requires verified Stripe settlement.');
            }

            if (in_array($registration->status, [RegistrationStatus::Cancelled, RegistrationStatus::Rejected], true)) {
                throw new BookingException('Cannot simulate payment for a cancelled or rejected registration.');
            }

            if ($registration->isConfirmed() && $registration->payments()->where('status', PaymentStatus::Succeeded)->exists()) {
                return $registration;
            }

            $payment = Payment::firstOrCreate(
                ['registration_id' => $registration->id],
                [
                    'reference' => 'PAY-'.Str::upper((string) Str::ulid()),
                    'provider' => 'simulated',
                    'environment' => 'local',
                    'amount_cents' => $registration->total_cents,
                    'currency' => 'MYR',
                    'status' => PaymentStatus::Pending,
                ]
            );

            $payment->update([
                'provider' => 'simulated',
                'environment' => 'local',
                'status' => PaymentStatus::Succeeded,
                'paid_at' => now(),
                'merchant_reference' => 'SIMULATED-'.Str::upper(Str::random(10)),
            ]);

            $fromStatus = $registration->status->value;

            $registration->update([
                'status' => RegistrationStatus::Confirmed,
                'reservation_expires_at' => null,
            ]);

            SeatReservation::updateOrCreate(
                ['registration_id' => $registration->id],
                [
                    'training_session_id' => $session->id,
                    'seat_count' => $registration->seat_count,
                    'status' => ReservationStatus::Committed,
                    'expires_at' => null,
                    'committed_at' => now(),
                ]
            );

            RegistrationStatusHistory::create([
                'registration_id' => $registration->id,
                'from_status' => $fromStatus,
                'to_status' => RegistrationStatus::Confirmed->value,
                'reason' => 'Payment received (simulated)',
                'changed_by' => $staff?->id,
            ]);

            AuditLog::create([
                'user_id' => $staff?->id,
                'event' => 'payment.simulated',
                'subject_type' => Registration::class,
                'subject_id' => $registration->id,
                'metadata' => [
                    'reference' => $registration->reference,
                    'payment_reference' => $payment->reference,
                    'amount_cents' => $payment->amount_cents,
                ],
            ]);

            DB::afterCommit(function () use ($registration) {
                NotificationService::sendRegistrationConfirmed($registration);
            });

            return $registration;
        }, 5);
    }

    /** @return array{TrainingSession, Registration} */
    private static function lockRegistration(Registration $expected, bool $rejectStale, ?RegistrationStatus $reviewedStatus = null): array
    {
        $session = TrainingSession::whereKey($expected->training_session_id)->lockForUpdate()->firstOrFail();
        $current = Registration::with('company')->whereKey($expected->id)->lockForUpdate()->firstOrFail();

        if ($current->training_session_id !== $session->id
            || ($rejectStale && $current->getRawOriginal('status') !== ($reviewedStatus?->value ?? $expected->getRawOriginal('status')))) {
            throw new BookingException('This registration has changed. Refresh it and review the latest decision before continuing.');
        }

        return [$session, $current];
    }

    private static function assertCompanyDecisionAllowed(Registration $registration, ?CompanyCoordinator $approver): void
    {
        if (! $registration->requiresCompanyApproval() || ! $registration->isAwaitingApproval()
            || ! $approver?->canApproveBooking($registration)) {
            throw new BookingException('This booking requires a decision from an authorized company approver.');
        }

        if ($registration->companyApprovalHoldExpiresAt()?->lte(now())) {
            throw new BookingException('The company approval hold has expired. Submit a new booking.');
        }
    }
}
