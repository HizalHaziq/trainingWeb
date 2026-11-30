<?php

namespace App\Models;

use App\Enums\CompanyCoordinatorRole;
use App\Enums\CompanyCoordinatorStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class CompanyCoordinator extends DomainModel
{
    /**
     * @var array<string, bool>
     */
    private static array $tableExistsCache = [];

    protected $fillable = [
        'company_id',
        'user_id',
        'position',
        'phone',
        'role',
        'status',
        'is_primary',
        'verification_method',
        'verification_notes',
        'verified_by',
        'verified_at',
        'rejection_reason',
        'mfa_enabled',
        'mfa_secret',
        'mfa_recovery_codes',
        'mfa_confirmed_at',
        'last_login_at',
        'booking_permissions',
    ];

    protected $hidden = [
        'mfa_secret',
        'mfa_recovery_codes',
    ];

    protected function casts(): array
    {
        return [
            'role' => CompanyCoordinatorRole::class,
            'status' => CompanyCoordinatorStatus::class,
            'is_primary' => 'boolean',
            'verified_at' => 'immutable_datetime',
            'mfa_enabled' => 'boolean',
            'mfa_secret' => 'encrypted',
            'mfa_recovery_codes' => 'encrypted:array',
            'mfa_confirmed_at' => 'immutable_datetime',
            'last_login_at' => 'immutable_datetime',
            'booking_permissions' => 'array',
        ];
    }

    public static function supportsCompanyPortalSchema(?string $connection = null): bool
    {
        $conn = $connection ?? (new static)->getConnectionName() ?? config('database.default');
        $cacheKey = (string) $conn;

        if (! array_key_exists($cacheKey, self::$tableExistsCache)) {
            try {
                self::$tableExistsCache[$cacheKey] = Schema::connection($conn)->hasTable('company_coordinators')
                    && Schema::connection($conn)->hasTable('company_employees')
                    && Schema::connection($conn)->hasTable('company_recovery_requests')
                    && Company::supportsExtendedVerificationSchema($conn);
            } catch (\Throwable) {
                self::$tableExistsCache[$cacheKey] = false;
            }
        }

        return self::$tableExistsCache[$cacheKey];
    }

    public static function flushSchemaCache(): void
    {
        self::$tableExistsCache = [];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function verifiedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', CompanyCoordinatorStatus::Approved->value);
    }

    public function scopePendingApproval(Builder $query): Builder
    {
        return $query->where('status', CompanyCoordinatorStatus::PendingApproval->value);
    }

    public static function activeForActor(User $actor, int $companyId): ?self
    {
        return self::query()
            ->approved()
            ->where('company_id', $companyId)
            ->where('user_id', $actor->getKey())
            ->whereHas('user', fn (Builder $query) => $query->where('is_active', true))
            ->whereHas('company', fn (Builder $query) => $query->verified())
            ->lockForUpdate()
            ->first();
    }

    public function isApproved(): bool
    {
        return $this->status === CompanyCoordinatorStatus::Approved;
    }

    public function isPendingApproval(): bool
    {
        return $this->status === CompanyCoordinatorStatus::PendingApproval;
    }

    public function isRejected(): bool
    {
        return $this->status === CompanyCoordinatorStatus::Rejected;
    }

    public function isSuspended(): bool
    {
        return $this->status === CompanyCoordinatorStatus::Suspended;
    }

    public function hasActivePortalAccess(): bool
    {
        return $this->isApproved()
            && ($this->user?->is_active ?? false)
            && ($this->company?->isVerified() ?? false);
    }

    public function accessRevision(): ?int
    {
        return AuditLog::whereMorphedTo('subject', $this)
            ->whereIn('event', ['company_account.suspended', 'company_account.rejected', 'company_account.staff_assisted_recovery', 'company_account.password_changed'])
            ->max('id');
    }

    public function hasMfaEnabled(): bool
    {
        return (bool) $this->mfa_enabled && filled($this->mfa_secret);
    }

    public function canApproveBookings(): bool
    {
        return $this->role->canManageCoordinators() || ($this->booking_permissions['approve'] ?? false);
    }

    public function canApproveBooking(Registration $registration): bool
    {
        return $this->company_id === $registration->company_id && $this->canApproveBookings()
            && ($this->user_id !== $registration->user_id || ($this->booking_permissions['self_approve'] ?? false));
    }

    public function canManageBookingBilling(): bool
    {
        return $this->role->canManageCoordinators() || ($this->booking_permissions['billing'] ?? false);
    }
}
