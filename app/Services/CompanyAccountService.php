<?php

namespace App\Services;

use App\Enums\CompanyCoordinatorRole;
use App\Enums\CompanyCoordinatorStatus;
use App\Enums\CompanyVerificationStatus;
use App\Enums\StaffRole;
use App\Exceptions\BookingException;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\CompanyCoordinator;
use App\Models\CompanyRecoveryRequest;
use App\Models\User;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CompanyAccountService
{
    private const ORGANIZATION_NAME_CONFLICT = 'This organization may already be registered. Request access to the existing company instead.';

    private const ORGANIZATION_REGISTRATION_NUMBER_CONFLICT = 'This business registration number may already be registered. Request access to the existing company instead.';

    private const POSSIBLE_DUPLICATE_CONFIRMATION_REQUIRED = 'A similar organization may already be registered. If this application is for a distinct legal entity or branch, tick the confirmation box below so MIROS staff can review it, or request access to the existing company instead.';

    private const LOGIN_CONFLICT = 'We could not complete registration with these details. Please check your representative login email address or contact MIROS Training Secretariat for assistance.';

    public const VERIFICATION_METHODS = [
        'ssm_certificate' => 'SSM Certificate / Corporate Profile Check',
        'authorization_letter' => 'Official Letter of Authorization',
        'phone_callback' => 'Verified Corporate Phone Callback',
        'in_person' => 'In-Person Representative Verification',
    ];

    /**
     * Register a new company account and its primary representative.
     *
     * Never auto-approves based on registration number or email domain.
     * Preserves duplicate-company detection from CompanyDirectoryService.
     *
     * @param  array{
     *     company_name: string,
     *     registration_number?: ?string,
     *     company_email: string,
     *     company_phone: string,
     *     billing_address?: ?string,
     *     representative_name: string,
     *     representative_position: string,
     *     login_email: string,
     *     password: string,
     *     acknowledge_possible_duplicate?: bool,
     * }  $data
     * @return array{company: Company, coordinator: CompanyCoordinator, user: User}
     *
     * @throws BookingException
     */
    public static function registerCompanyAccount(#[\SensitiveParameter] array $data): array
    {
        if (! CompanyCoordinator::supportsCompanyPortalSchema()) {
            throw new BookingException('Company Portal schema is not active on this database yet.');
        }

        $companyNameKey = hash('sha256', CompanyDirectoryService::normalizeCoreName($data['company_name'] ?? ''));

        try {
            return Cache::lock('company-register:organization:'.$companyNameKey, 60)
                ->block(5, fn (): array => self::createPendingCompanyAccount($data));
        } catch (LockTimeoutException) {
            throw new BookingException('Company registration is busy. Please wait a moment and try again.', field: 'registration');
        }
    }

    /**
     * @param  array{company_name: string, registration_number?: ?string, company_email: string, company_phone: string, billing_address?: ?string, representative_name: string, representative_position: string, login_email: string, password: string, acknowledge_possible_duplicate?: bool}  $data
     * @return array{company: Company, coordinator: CompanyCoordinator, user: User}
     */
    private static function createPendingCompanyAccount(#[\SensitiveParameter] array $data): array
    {
        $companyName = trim((string) ($data['company_name'] ?? ''));
        $regNumber = filled($data['registration_number'] ?? null) ? trim((string) $data['registration_number']) : null;
        $companyEmail = strtolower(trim((string) ($data['company_email'] ?? '')));
        $companyPhone = trim((string) ($data['company_phone'] ?? ''));
        $billingAddress = filled($data['billing_address'] ?? null) ? trim((string) $data['billing_address']) : null;
        $repName = trim((string) ($data['representative_name'] ?? ''));
        $repPosition = trim((string) ($data['representative_position'] ?? ''));
        $loginEmail = strtolower(trim((string) ($data['login_email'] ?? '')));
        $password = (string) ($data['password'] ?? '');

        if ($companyName === '' || $repName === '' || $repPosition === '' || $loginEmail === '' || $password === '') {
            throw new BookingException('All required company and representative details must be provided.', field: 'registration');
        }

        $duplicate = CompanyDirectoryService::detectDuplicates([
            'name' => $companyName,
            'registration_number' => $regNumber,
            'billing_email' => $companyEmail,
            'phone' => $companyPhone,
        ]);

        if ($duplicate['type'] === 'strong') {
            if ($duplicate['reason_code'] === 'registration_number') {
                throw new BookingException(self::ORGANIZATION_REGISTRATION_NUMBER_CONFLICT, field: 'registration_number');
            }

            throw new BookingException(self::ORGANIZATION_NAME_CONFLICT, field: 'company_name');
        }

        if ($duplicate['type'] === 'possible' && empty($data['acknowledge_possible_duplicate'])) {
            throw new BookingException(self::POSSIBLE_DUPLICATE_CONFIRMATION_REQUIRED, field: 'acknowledge_possible_duplicate');
        }

        if (User::query()->where('email', $loginEmail)->exists()) {
            throw new BookingException(self::LOGIN_CONFLICT, field: 'registration');
        }

        return DB::transaction(function () use (
            $companyName,
            $regNumber,
            $companyEmail,
            $companyPhone,
            $billingAddress,
            $repName,
            $repPosition,
            $loginEmail,
            $password,
            $duplicate
        ): array {
            try {
                $company = Company::create([
                    'name' => $companyName,
                    'registration_number' => $regNumber,
                    'verification_status' => CompanyVerificationStatus::PendingVerification,
                    'submission_source' => 'company_portal_registration',
                    'billing_email' => $companyEmail !== '' ? $companyEmail : null,
                    'contact_person' => $repName,
                    'billing_address' => $billingAddress,
                    'phone' => $companyPhone !== '' ? $companyPhone : null,
                    'duplicate_review_flag' => $duplicate['type'] === 'possible',
                    'duplicate_of_company_id' => $duplicate['matched_company']?->id,
                    'duplicate_review_notes' => $duplicate['staff_notes'],
                ]);
            } catch (UniqueConstraintViolationException) {
                throw new BookingException(self::ORGANIZATION_REGISTRATION_NUMBER_CONFLICT, field: 'registration_number');
            }

            try {
                $user = User::create([
                    'name' => $repName,
                    'email' => $loginEmail,
                    'password' => Hash::make($password),
                ]);
            } catch (UniqueConstraintViolationException) {
                throw new BookingException(self::LOGIN_CONFLICT, field: 'registration');
            }
            $user->forceFill([
                'is_active' => true,
                'email_verified_at' => null,
            ])->save();

            if (! $user->hasRole(StaffRole::Participant->value)) {
                $user->assignRole(StaffRole::Participant->value);
            }

            $coordinator = CompanyCoordinator::create([
                'company_id' => $company->id,
                'user_id' => $user->id,
                'position' => $repPosition,
                'phone' => $companyPhone !== '' ? $companyPhone : null,
                'role' => CompanyCoordinatorRole::PrimaryCoordinator,
                'status' => CompanyCoordinatorStatus::PendingApproval,
                'is_primary' => true,
            ]);

            AuditLog::create([
                'user_id' => $user->id,
                'event' => 'company_account.registered_pending_approval',
                'subject_type' => CompanyCoordinator::class,
                'subject_id' => $coordinator->id,
                'metadata' => [
                    'company_id' => $company->id,
                    'company_name' => $company->name,
                    'registration_number' => $company->registration_number,
                    'coordinator_email' => $user->email,
                    'position' => $repPosition,
                    'duplicate_review_flag' => (bool) $company->duplicate_review_flag,
                ],
            ]);

            return [
                'company' => $company,
                'coordinator' => $coordinator,
                'user' => $user,
            ];
        }, 5);
    }

    /**
     * Add an additional coordinator under an already approved company.
     *
     * Requires Primary Coordinator authority. New coordinators added by a company
     * enter `pending_approval` so MIROS staff can verify their authority unless
     * explicitly created and approved by authorized MIROS staff.
     *
     * @param  array{name: string, email: string, position: string, phone?: ?string, role: string, password: string}  $data
     *
     * @throws BookingException
     */
    public static function addCoordinator(
        Company $company,
        array $data,
        User $actor,
        bool $staffApproved = false,
        ?string $verificationMethod = null,
        ?string $verificationNotes = null
    ): CompanyCoordinator {
        if ($staffApproved) {
            Gate::forUser($actor)->authorize('companies.manage');
        }

        $email = strtolower(trim((string) ($data['email'] ?? '')));
        $name = trim((string) ($data['name'] ?? ''));
        $position = trim((string) ($data['position'] ?? ''));
        $phone = filled($data['phone'] ?? null) ? trim((string) $data['phone']) : null;
        $role = CompanyCoordinatorRole::tryFrom((string) ($data['role'] ?? 'coordinator')) ?? CompanyCoordinatorRole::Coordinator;
        $password = (string) ($data['password'] ?? '');

        if ($role === CompanyCoordinatorRole::PrimaryCoordinator) {
            throw new BookingException('Approve an individual coordinator account first, then use the primary transfer action.');
        }

        if ($name === '' || $email === '' || $position === '' || $password === '') {
            throw new BookingException('Coordinator name, email, position, and password are required.');
        }

        if (User::query()->where('email', $email)->exists()) {
            throw new BookingException('An account with this email address already exists.');
        }

        return DB::transaction(function () use (
            $company,
            $name,
            $email,
            $position,
            $phone,
            $role,
            $password,
            $actor,
            $staffApproved,
            $verificationMethod,
            $verificationNotes
        ): CompanyCoordinator {
            if (! $staffApproved && ! $actor->can('companies.manage')) {
                $requester = CompanyCoordinator::activeForActor($actor, $company->id);
                abort_unless($requester?->role->canManageCoordinators() && $role !== CompanyCoordinatorRole::PrimaryCoordinator, 403);
            }
            $user = User::create([
                'name' => $name,
                'email' => $email,
                'password' => Hash::make($password),
            ]);
            $user->forceFill([
                'is_active' => true,
                'email_verified_at' => $staffApproved ? now() : null,
            ])->save();

            if (! $user->hasRole(StaffRole::Participant->value)) {
                $user->assignRole(StaffRole::Participant->value);
            }

            $coordinator = CompanyCoordinator::create([
                'company_id' => $company->id,
                'user_id' => $user->id,
                'position' => $position,
                'phone' => $phone,
                'role' => $role,
                'status' => $staffApproved ? CompanyCoordinatorStatus::Approved : CompanyCoordinatorStatus::PendingApproval,
                'is_primary' => $role === CompanyCoordinatorRole::PrimaryCoordinator,
                'verification_method' => $staffApproved ? ($verificationMethod ?? 'authorization_letter') : null,
                'verification_notes' => $staffApproved ? $verificationNotes : null,
                'verified_by' => $staffApproved ? $actor->id : null,
                'verified_at' => $staffApproved ? now() : null,
            ]);

            AuditLog::create([
                'user_id' => $actor->id,
                'event' => $staffApproved ? 'company_coordinator.added_approved' : 'company_coordinator.requested_pending_approval',
                'subject_type' => CompanyCoordinator::class,
                'subject_id' => $coordinator->id,
                'metadata' => [
                    'company_id' => $company->id,
                    'coordinator_email' => $user->email,
                    'role' => $role->value,
                    'status' => $coordinator->status->value,
                ],
            ]);

            return $coordinator;
        }, 5);
    }

    /**
     * Authorize and approve a pending company coordinator (and verify its company if pending).
     *
     * @throws BookingException
     */
    public static function approveCoordinator(
        CompanyCoordinator $coordinator,
        User $staff,
        string $verificationMethod,
        ?string $notes = null,
        bool $alsoVerifyCompany = true
    ): CompanyCoordinator {
        Gate::forUser($staff)->authorize('companies.manage');

        if (! array_key_exists($verificationMethod, self::VERIFICATION_METHODS)) {
            throw new BookingException('Select an approved representative verification method.');
        }

        return DB::transaction(function () use ($coordinator, $staff, $verificationMethod, $notes, $alsoVerifyCompany): CompanyCoordinator {
            $locked = CompanyCoordinator::with(['company', 'user'])->lockForUpdate()->findOrFail($coordinator->id);
            $company = Company::lockForUpdate()->findOrFail($locked->company_id);

            if ($company->isRejected() || $company->isInactive()) {
                throw new BookingException("Cannot approve coordinator while organization \"{$company->name}\" is {$company->resolvedVerificationStatus()->label()}.");
            }

            if (! $company->isVerified()) {
                if (! $alsoVerifyCompany) {
                    throw new BookingException('The organization must be verified before approving a coordinator.');
                }

                CompanyVerificationService::verify($company, $staff, $notes ?? "Verified during coordinator approval ({$verificationMethod}).");
            }

            $previousStatus = $locked->status->value;
            $locked->update([
                'status' => CompanyCoordinatorStatus::Approved,
                'verification_method' => $verificationMethod,
                'verification_notes' => filled($notes) ? trim((string) $notes) : $locked->verification_notes,
                'verified_by' => $staff->id,
                'verified_at' => now(),
                'rejection_reason' => null,
            ]);

            $locked->user->forceFill([
                'is_active' => true,
                'email_verified_at' => $locked->user->email_verified_at ?? now(),
            ])->save();

            AuditLog::create([
                'user_id' => $staff->id,
                'event' => 'company_account.approved',
                'subject_type' => CompanyCoordinator::class,
                'subject_id' => $locked->id,
                'metadata' => [
                    'company_id' => $company->id,
                    'company_name' => $company->name,
                    'coordinator_email' => $locked->user->email,
                    'previous_status' => $previousStatus,
                    'new_status' => CompanyCoordinatorStatus::Approved->value,
                    'verification_method' => $verificationMethod,
                    'notes' => $notes,
                ],
            ]);

            return $locked->fresh(['company', 'user']);
        }, 5);
    }

    /**
     * Reject a pending company coordinator application (and optionally reject a pending company).
     *
     * @throws BookingException
     */
    public static function rejectCoordinator(
        CompanyCoordinator $coordinator,
        User $staff,
        string $reason,
        bool $alsoRejectPendingCompany = false
    ): CompanyCoordinator {
        Gate::forUser($staff)->authorize('companies.manage');

        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw new BookingException('Provide a reason for rejecting this company coordinator application.');
        }

        return DB::transaction(function () use ($coordinator, $staff, $cleanReason, $alsoRejectPendingCompany): CompanyCoordinator {
            $locked = CompanyCoordinator::with(['company', 'user'])->lockForUpdate()->findOrFail($coordinator->id);
            $previousStatus = $locked->status->value;

            $locked->update([
                'status' => CompanyCoordinatorStatus::Rejected,
                'rejection_reason' => $cleanReason,
                'verified_by' => null,
                'verified_at' => null,
            ]);

            $locked->user->forceFill(['remember_token' => Str::random(60)])->save();

            if ($alsoRejectPendingCompany && $locked->company->isPendingVerification()) {
                CompanyVerificationService::reject($locked->company, $staff, $cleanReason);
            }

            AuditLog::create([
                'user_id' => $staff->id,
                'event' => 'company_account.rejected',
                'subject_type' => CompanyCoordinator::class,
                'subject_id' => $locked->id,
                'metadata' => [
                    'company_id' => $locked->company_id,
                    'coordinator_email' => $locked->user->email,
                    'previous_status' => $previousStatus,
                    'reason' => $cleanReason,
                ],
            ]);

            return $locked->fresh(['company', 'user']);
        }, 5);
    }

    public static function transferPrimary(CompanyCoordinator $successor, int $departingId, User $staff, string $reason): void
    {
        Gate::forUser($staff)->authorize('companies.manage');
        if (blank($reason) || mb_strlen($reason) > 500) {
            throw new BookingException('Record the verified reason for replacing the primary representative.');
        }
        DB::transaction(function () use ($successor, $departingId, $staff, $reason): void {
            $company = Company::whereKey($successor->company_id)->lockForUpdate()->firstOrFail();
            $accounts = $company->coordinators()->whereKey([$successor->id, $departingId])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $incoming = $accounts->get($successor->id);
            $outgoing = $accounts->get($departingId);
            if (! $incoming?->hasActivePortalAccess() || $incoming->is_primary || ! $outgoing?->is_primary || $incoming->is($outgoing)) {
                throw new BookingException('Select an approved successor and the current primary representative of this company.');
            }
            $incoming->update(['is_primary' => true, 'role' => CompanyCoordinatorRole::PrimaryCoordinator]);
            $outgoing->update(['is_primary' => false, 'role' => CompanyCoordinatorRole::Coordinator]);
            self::suspendCoordinator($outgoing, $staff, $reason);
            AuditLog::create(['user_id' => $staff->id, 'event' => 'company_account.primary_transferred',
                'subject_type' => CompanyCoordinator::class, 'subject_id' => $incoming->id,
                'metadata' => ['company_id' => $company->id, 'departing_coordinator_id' => $outgoing->id, 'reason' => $reason]]);
        }, 5);
    }

    /**
     * Suspend an active company coordinator.
     *
     * @throws BookingException
     */
    public static function suspendCoordinator(CompanyCoordinator $coordinator, User $actor, string $reason): CompanyCoordinator
    {
        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw new BookingException('Provide a reason when suspending a coordinator.');
        }

        return DB::transaction(function () use ($coordinator, $actor, $cleanReason): CompanyCoordinator {
            $locked = CompanyCoordinator::with('user')->lockForUpdate()->findOrFail($coordinator->id);
            if (! $actor->can('companies.manage')) {
                $requester = CompanyCoordinator::activeForActor($actor, $locked->company_id);
                abort_unless($requester?->role->canManageCoordinators() && $requester->id !== $locked->id, 403);
            }
            $locked->user->forceFill(['remember_token' => Str::random(60)])->save();
            $previousStatus = $locked->status->value;

            $locked->update([
                'status' => CompanyCoordinatorStatus::Suspended,
                'rejection_reason' => $cleanReason,
            ]);

            AuditLog::create([
                'user_id' => $actor->id,
                'event' => 'company_account.suspended',
                'subject_type' => CompanyCoordinator::class,
                'subject_id' => $locked->id,
                'metadata' => [
                    'company_id' => $locked->company_id,
                    'coordinator_email' => $locked->user->email,
                    'previous_status' => $previousStatus,
                    'reason' => $cleanReason,
                ],
            ]);

            return $locked->fresh(['company', 'user']);
        }, 5);
    }

    /**
     * Submit a staff-assisted account recovery request (never relies on unverified email password resets).
     *
     * @param  array{identifier: string, company_name: string, requester_name: string, contact_phone?: ?string, reason: string}  $data
     */
    public static function submitRecoveryRequest(array $data): CompanyRecoveryRequest
    {
        $identifier = strtolower(trim((string) ($data['identifier'] ?? '')));
        $user = User::query()->where('email', $identifier)->first();
        $coordinator = $user
            ? CompanyCoordinator::query()->where('user_id', $user->id)->latest('id')->first()
            : null;

        $request = CompanyRecoveryRequest::create([
            'company_id' => $coordinator?->company_id,
            'company_coordinator_id' => $coordinator?->id,
            'submitted_identifier' => $identifier,
            'submitted_company_name' => trim((string) ($data['company_name'] ?? '')),
            'requester_name' => trim((string) ($data['requester_name'] ?? '')),
            'contact_phone' => filled($data['contact_phone'] ?? null) ? trim((string) $data['contact_phone']) : null,
            'reason' => trim((string) ($data['reason'] ?? '')),
            'status' => 'pending',
        ]);

        AuditLog::create([
            'user_id' => null,
            'event' => 'company_account.recovery_requested',
            'subject_type' => CompanyRecoveryRequest::class,
            'subject_id' => $request->id,
            'metadata' => [
                'company_id' => $request->company_id,
                'matched_coordinator' => $coordinator !== null,
            ],
        ]);

        return $request;
    }

    /**
     * Staff-assisted password reset after out-of-band identity verification.
     *
     * @throws BookingException
     */
    public static function staffResetCoordinatorAccess(
        CompanyCoordinator $coordinator,
        User $staff,
        string $notes,
        bool $resetMfa = false
    ): string {
        Gate::forUser($staff)->authorize('companies.manage');

        $cleanNotes = trim($notes);
        if ($cleanNotes === '') {
            throw new BookingException('Verification notes are required before resetting coordinator credentials.');
        }

        $temporaryPassword = 'Miros!'.Str::password(14, letters: true, numbers: true, symbols: true, spaces: false);

        DB::transaction(function () use ($coordinator, $staff, $cleanNotes, $resetMfa, $temporaryPassword): void {
            $locked = CompanyCoordinator::with('user')->lockForUpdate()->findOrFail($coordinator->id);
            $locked->user->forceFill([
                'password' => Hash::make($temporaryPassword),
                'remember_token' => Str::random(60),
            ])->save();

            if ($resetMfa) {
                $locked->update([
                    'mfa_enabled' => false,
                    'mfa_secret' => null,
                    'mfa_recovery_codes' => null,
                    'mfa_confirmed_at' => null,
                ]);
            }

            CompanyRecoveryRequest::query()
                ->where('company_coordinator_id', $locked->id)
                ->where('status', 'pending')
                ->update([
                    'status' => 'verified_and_reset',
                    'handled_by' => $staff->id,
                    'handled_at' => now(),
                    'staff_notes' => $cleanNotes,
                ]);

            AuditLog::create([
                'user_id' => $staff->id,
                'event' => 'company_account.staff_assisted_recovery',
                'subject_type' => CompanyCoordinator::class,
                'subject_id' => $locked->id,
                'metadata' => [
                    'company_id' => $locked->company_id,
                    'coordinator_email' => $locked->user->email,
                    'mfa_reset' => $resetMfa,
                    'notes' => $cleanNotes,
                ],
            ]);
        }, 5);

        return $temporaryPassword;
    }
}
