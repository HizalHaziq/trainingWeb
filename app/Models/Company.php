<?php

namespace App\Models;

use App\Enums\CompanyVerificationStatus;
use App\Enums\RegistrationStatus;
use App\Services\CompanyDirectoryService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

class Company extends DomainModel
{
    private const EXTENDED_COLUMNS = [
        'verification_status',
        'canonical_registration_number',
        'normalized_name',
        'core_normalized_name',
        'submission_source',
        'duplicate_of_company_id',
        'duplicate_review_flag',
        'duplicate_review_notes',
        'verified_at',
        'verified_by',
        'rejection_reason',
        'correction_notes',
    ];

    /**
     * @var array<string, bool>
     */
    private static array $extendedSchemaCache = [];

    protected $fillable = [
        'name',
        'registration_number',
        'verification_status',
        'canonical_registration_number',
        'normalized_name',
        'core_normalized_name',
        'billing_email',
        'contact_person',
        'billing_address',
        'phone',
        'submission_source',
        'duplicate_of_company_id',
        'duplicate_review_flag',
        'duplicate_review_notes',
        'verified_at',
        'verified_by',
        'rejection_reason',
        'correction_notes',
    ];

    protected function casts(): array
    {
        return [
            'verification_status' => CompanyVerificationStatus::class,
            'duplicate_review_flag' => 'boolean',
            'verified_at' => 'immutable_datetime',
        ];
    }

    public static function supportsExtendedVerificationSchema(?string $connection = null): bool
    {
        $conn = $connection ?? (new static)->getConnectionName() ?? config('database.default');
        $cacheKey = (string) $conn;

        if (! array_key_exists($cacheKey, self::$extendedSchemaCache)) {
            try {
                self::$extendedSchemaCache[$cacheKey] = Schema::connection($conn)->hasColumn('companies', 'verification_status');
            } catch (\Throwable) {
                self::$extendedSchemaCache[$cacheKey] = false;
            }
        }

        return self::$extendedSchemaCache[$cacheKey];
    }

    public static function flushSchemaCache(): void
    {
        self::$extendedSchemaCache = [];
    }

    protected static function booted(): void
    {
        static::saving(function (self $company): void {
            if (! self::supportsExtendedVerificationSchema($company->getConnectionName())) {
                foreach (self::EXTENDED_COLUMNS as $column) {
                    $company->offsetUnset($column);
                }

                return;
            }

            if ($company->verification_status === null) {
                $company->verification_status = CompanyVerificationStatus::Verified;
            }

            if (! filled($company->submission_source)) {
                $company->submission_source = 'staff';
            }

            $normalizedName = CompanyDirectoryService::normalizeLegalName((string) $company->name);
            $coreName = CompanyDirectoryService::normalizeCoreName((string) $company->name);

            $company->normalized_name = $normalizedName !== '' ? $normalizedName : null;
            $company->core_normalized_name = $coreName !== '' ? $coreName : null;

            $canonical = CompanyDirectoryService::canonicalizeRegistrationNumber($company->registration_number);
            if ($canonical !== null) {
                $collisionExists = self::query()
                    ->where('canonical_registration_number', $canonical)
                    ->when($company->exists, fn (Builder $query) => $query->whereKeyNot($company->getKey()))
                    ->exists();

                $company->canonical_registration_number = $collisionExists ? null : $canonical;
            } else {
                $company->canonical_registration_number = null;
            }
        });
    }

    public function participants(): HasMany
    {
        return $this->hasMany(Participant::class);
    }

    public function coordinators(): HasMany
    {
        return $this->hasMany(CompanyCoordinator::class);
    }

    public function approvedCoordinators(): HasMany
    {
        return $this->coordinators()->approved();
    }

    public function companyEmployees(): HasMany
    {
        return $this->hasMany(CompanyEmployee::class);
    }

    public function activeEmployees(): HasMany
    {
        return $this->companyEmployees()->active();
    }

    public function formerEmployees(): HasMany
    {
        return $this->companyEmployees()->former();
    }

    public function recoveryRequests(): HasMany
    {
        return $this->hasMany(CompanyRecoveryRequest::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    public function pendingRegistrations(): HasMany
    {
        return $this->registrations()->whereIn('status', [
            RegistrationStatus::Pending,
            RegistrationStatus::AwaitingApproval,
        ]);
    }

    public function confirmedRegistrations(): HasMany
    {
        return $this->registrations()->whereIn('status', [
            RegistrationStatus::Confirmed,
            RegistrationStatus::Completed,
        ]);
    }

    public function duplicateOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'duplicate_of_company_id');
    }

    public function duplicateProposals(): HasMany
    {
        return $this->hasMany(self::class, 'duplicate_of_company_id');
    }

    public function verifiedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function scopeVerified(Builder $query): Builder
    {
        if (! self::supportsExtendedVerificationSchema()) {
            return $query;
        }

        return $query->where('verification_status', CompanyVerificationStatus::Verified->value);
    }

    public function scopeEligibleForSelection(Builder $query): Builder
    {
        return $this->scopeVerified($query);
    }

    public function scopePendingVerification(Builder $query): Builder
    {
        if (! self::supportsExtendedVerificationSchema()) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where('verification_status', CompanyVerificationStatus::PendingVerification->value);
    }

    public function scopePotentialDuplicates(Builder $query): Builder
    {
        if (! self::supportsExtendedVerificationSchema()) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where('duplicate_review_flag', true);
    }

    public function resolvedVerificationStatus(): CompanyVerificationStatus
    {
        if (! self::supportsExtendedVerificationSchema($this->getConnectionName())) {
            return CompanyVerificationStatus::Verified;
        }

        if ($this->verification_status instanceof CompanyVerificationStatus) {
            return $this->verification_status;
        }

        if (is_string($this->verification_status) && $this->verification_status !== '') {
            return CompanyVerificationStatus::tryFrom($this->verification_status) ?? CompanyVerificationStatus::Verified;
        }

        return CompanyVerificationStatus::Verified;
    }

    public function isVerified(): bool
    {
        return $this->resolvedVerificationStatus() === CompanyVerificationStatus::Verified;
    }

    public function isPendingVerification(): bool
    {
        return $this->resolvedVerificationStatus() === CompanyVerificationStatus::PendingVerification;
    }

    public function needsCorrection(): bool
    {
        return $this->resolvedVerificationStatus() === CompanyVerificationStatus::NeedsCorrection;
    }

    public function isRejected(): bool
    {
        return $this->resolvedVerificationStatus() === CompanyVerificationStatus::Rejected;
    }

    public function isInactive(): bool
    {
        return $this->resolvedVerificationStatus() === CompanyVerificationStatus::Inactive;
    }

    /**
     * @return array{
     *     company_id: int|null,
     *     name: string,
     *     registration_number: string|null,
     *     billing_email: string|null,
     *     contact_person: string|null,
     *     billing_address: string|null,
     *     phone: string|null,
     *     verification_status: string,
     *     captured_at: string
     * }
     */
    public function toRegistrationSnapshot(): array
    {
        return [
            'company_id' => $this->id,
            'name' => (string) $this->name,
            'registration_number' => $this->registration_number,
            'billing_email' => $this->billing_email,
            'contact_person' => $this->contact_person,
            'billing_address' => $this->billing_address,
            'phone' => $this->phone,
            'verification_status' => $this->resolvedVerificationStatus()->value,
            'captured_at' => now()->toIso8601String(),
        ];
    }
}
