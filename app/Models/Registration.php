<?php

namespace App\Models;

use App\Enums\RegistrationStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class Registration extends DomainModel
{
    /**
     * @var array<string, bool>
     */
    private static array $snapshotSchemaCache = [];

    /** @var array<string, bool> */
    private static array $approvalSchemaCache = [];

    protected $fillable = [
        'reference',
        'idempotency_key',
        'user_id',
        'training_session_id',
        'company_id',
        'company_snapshot',
        'company_approval_required',
        'sponsorship',
        'status',
        'seat_count',
        'total_cents',
        'currency',
        'terms_version',
        'terms_accepted_at',
        'reservation_expires_at',
        'submitted_at',
        'cancellation_reason',
        'rejection_reason',
        'admin_notes',
        'resolution_required',
        'resolution_reason',
        'resolution_notes',
        'resolved_at',
        'resolved_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => RegistrationStatus::class,
            'company_snapshot' => 'array',
            'company_approval_required' => 'boolean',
            'seat_count' => 'integer',
            'total_cents' => 'integer',
            'resolution_required' => 'boolean',
            'terms_accepted_at' => 'immutable_datetime',
            'reservation_expires_at' => 'immutable_datetime',
            'submitted_at' => 'immutable_datetime',
            'resolved_at' => 'immutable_datetime',
        ];
    }

    public static function supportsCompanySnapshotSchema(?string $connection = null): bool
    {
        $conn = $connection ?? (new static)->getConnectionName() ?? config('database.default');
        $cacheKey = (string) $conn;

        if (! array_key_exists($cacheKey, self::$snapshotSchemaCache)) {
            try {
                self::$snapshotSchemaCache[$cacheKey] = Schema::connection($conn)->hasColumn('registrations', 'company_snapshot');
            } catch (\Throwable) {
                self::$snapshotSchemaCache[$cacheKey] = false;
            }
        }

        return self::$snapshotSchemaCache[$cacheKey];
    }

    public static function flushSchemaCache(): void
    {
        self::$snapshotSchemaCache = [];
        self::$approvalSchemaCache = [];
    }

    public static function supportsCompanyApproval(?string $connection = null): bool
    {
        $connection ??= config('database.default');

        return self::$approvalSchemaCache[$connection] ??= Schema::connection($connection)
            ->hasColumn('registrations', 'company_approval_required');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(TrainingSession::class, 'training_session_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function registrationParticipants(): HasMany
    {
        return $this->hasMany(RegistrationParticipant::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function paymentAttempts(): HasMany
    {
        return $this->hasMany(PaymentAttempt::class);
    }

    public function receipt(): HasOne
    {
        return $this->hasOne(Receipt::class);
    }

    public function companyInvoice(): HasOne
    {
        return $this->hasOne(CompanyInvoice::class);
    }

    public function requiresCompanyApproval(): bool
    {
        return $this->sponsorship === 'company' && $this->company_approval_required === true;
    }

    public function accessCredential(): HasOne
    {
        return $this->hasOne(RegistrationAccessCredential::class);
    }

    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function requiresResolution(): bool
    {
        return (bool) $this->resolution_required;
    }

    public function latestPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    public function seatReservation(): HasOne
    {
        return $this->hasOne(SeatReservation::class)->latestOfMany();
    }

    public function seatReservations(): HasMany
    {
        return $this->hasMany(SeatReservation::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(RegistrationStatusHistory::class)->orderBy('created_at', 'desc');
    }

    public function isPending(): bool
    {
        return $this->status === RegistrationStatus::Pending;
    }

    public function isAwaitingPayment(): bool
    {
        return $this->status === RegistrationStatus::AwaitingPayment;
    }

    public function isAwaitingApproval(): bool
    {
        return $this->status === RegistrationStatus::AwaitingApproval;
    }

    public function companyDisplayName(): ?string
    {
        $snapshotName = is_array($this->company_snapshot)
            ? ($this->company_snapshot['name'] ?? null)
            : null;

        if (is_string($snapshotName) && trim($snapshotName) !== '') {
            return $snapshotName;
        }

        return $this->company?->name;
    }

    public function companySnapshotAttribute(string $key): ?string
    {
        if (is_array($this->company_snapshot) && array_key_exists($key, $this->company_snapshot)) {
            $value = $this->company_snapshot[$key];

            return is_string($value) && trim($value) !== '' ? $value : null;
        }

        $fallback = $this->company?->getAttribute($key);

        return is_string($fallback) && trim($fallback) !== '' ? $fallback : null;
    }

    public static function companyApprovalExpiryFrom(): ?CarbonImmutable
    {
        $cutover = config('training.company_approval_expiry_from');
        if (! is_string($cutover) || ! CarbonImmutable::canBeCreatedFromFormat($cutover, 'Y-m-d H:i:s')) {
            return null;
        }

        $date = CarbonImmutable::createFromFormat('Y-m-d H:i:s', $cutover, 'UTC');

        return $date?->format('Y-m-d H:i:s') === $cutover ? $date : null;
    }

    public function companyApprovalHoldExpiresAt(): ?CarbonImmutable
    {
        $cutover = self::companyApprovalExpiryFrom();

        return $this->isAwaitingApproval() && $this->sponsorship === 'company'
            && ($this->requiresCompanyApproval() || ($cutover !== null && $this->submitted_at?->gte($cutover)))
            ? $this->reservation_expires_at
            : null;
    }

    public function scopeOccupyingSeats(Builder $query): Builder
    {
        $cutover = self::companyApprovalExpiryFrom();
        $now = now();

        return $query->where(fn (Builder $seats) => $seats
            ->whereIn('status', [RegistrationStatus::Confirmed, RegistrationStatus::Completed])
            ->orWhere(fn (Builder $payment) => $payment
                ->whereIn('status', [RegistrationStatus::Pending, RegistrationStatus::AwaitingPayment])
                ->where(fn (Builder $hold) => $hold->whereNull('reservation_expires_at')->orWhere('reservation_expires_at', '>', $now)))
            ->orWhere(fn (Builder $approval) => $approval->where('status', RegistrationStatus::AwaitingApproval)
                ->where(fn (Builder $hold) => $hold->whereNull('reservation_expires_at')
                    ->orWhere('reservation_expires_at', '>', $now)
                    ->orWhere(fn (Builder $legacy) => $legacy
                        ->when(self::supportsCompanyApproval($query->getModel()->getConnectionName()),
                            fn (Builder $legacy) => $legacy->where('company_approval_required', false))
                        ->where(fn (Builder $untimed) => $untimed->where('sponsorship', '!=', 'company')
                            ->orWhereNull('submitted_at')
                            ->orWhere('submitted_at', '<', $cutover ?? '9999-12-31'))))));
    }

    public function scopeWithExpiredHold(Builder $query): Builder
    {
        $cutover = self::companyApprovalExpiryFrom();

        return $query->where('reservation_expires_at', '<=', now())
            ->where(fn (Builder $hold) => $hold->whereIn('status', [RegistrationStatus::Pending, RegistrationStatus::AwaitingPayment])
                ->when($cutover || self::supportsCompanyApproval($query->getModel()->getConnectionName()), fn (Builder $hold) => $hold->orWhere(fn (Builder $approval) => $approval
                    ->where('status', RegistrationStatus::AwaitingApproval)
                    ->where('sponsorship', 'company')
                    ->where(fn (Builder $timed) => $timed
                        ->when(self::supportsCompanyApproval($query->getModel()->getConnectionName()),
                            fn (Builder $timed) => $timed->orWhere('company_approval_required', true))
                        ->when($cutover, fn (Builder $timed) => $timed->orWhere('submitted_at', '>=', $cutover))))));
    }

    public function isConfirmed(): bool
    {
        return $this->status === RegistrationStatus::Confirmed;
    }

    public function isRejected(): bool
    {
        return $this->status === RegistrationStatus::Rejected;
    }

    public function isCancelled(): bool
    {
        return $this->status === RegistrationStatus::Cancelled;
    }

    public function isCompleted(): bool
    {
        return $this->status === RegistrationStatus::Completed;
    }

    public function totalFeeLabel(): string
    {
        return 'RM '.number_format($this->total_cents / 100, 2);
    }

    public function primaryApplicantName(): string
    {
        if ($this->relationLoaded('registrationParticipants')) {
            $firstName = $this->registrationParticipants->first()?->participant?->full_name;
            if (is_string($firstName) && trim($firstName) !== '') {
                return $firstName;
            }
        } else {
            $firstName = $this->registrationParticipants()->with('participant:id,full_name')->first()?->participant?->full_name;
            if (is_string($firstName) && trim($firstName) !== '') {
                return $firstName;
            }
        }

        return $this->user?->name ?? 'Individual Applicant';
    }

    public function applicantSummaryName(): string
    {
        if ($this->sponsorship === 'company') {
            return $this->companyDisplayName() ?? 'Company-sponsored booking';
        }

        return $this->primaryApplicantName();
    }

    public function sponsorshipLabel(): string
    {
        return $this->sponsorship === 'company' ? 'Company-sponsored' : 'Individual';
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            RegistrationStatus::Pending => 'Pending Review',
            RegistrationStatus::AwaitingApproval => 'Awaiting Approval',
            RegistrationStatus::AwaitingPayment => 'Awaiting Payment',
            RegistrationStatus::Confirmed => 'Confirmed',
            RegistrationStatus::Completed => 'Completed',
            RegistrationStatus::Rejected => 'Rejected',
            RegistrationStatus::Cancelled => 'Cancelled',
        };
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            RegistrationStatus::Confirmed, RegistrationStatus::Completed => 'success',
            RegistrationStatus::Pending, RegistrationStatus::AwaitingApproval => 'warning',
            RegistrationStatus::AwaitingPayment => 'info',
            RegistrationStatus::Cancelled, RegistrationStatus::Rejected => 'danger',
        };
    }

    protected static function booted(): void
    {
        static::creating(function (self $model): void {
            $model->reference ??= 'REG-'.Str::upper((string) Str::ulid());
        });

        static::saving(function (self $model): void {
            if (! self::supportsCompanySnapshotSchema($model->getConnectionName())) {
                $model->offsetUnset('company_snapshot');
            }
        });
    }
}
