<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use App\Enums\ReconciliationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Payment extends DomainModel
{
    protected $fillable = [
        'reference',
        'registration_id',
        'provider',
        'merchant_reference',
        'provider_payment_id',
        'provider_bill_id',
        'provider_transaction_id',
        'idempotency_key',
        'amount_cents',
        'paid_amount_cents',
        'currency',
        'payment_method',
        'bill_url',
        'environment',
        'status',
        'failure_reason',
        'reconciliation_status',
        'reconciled_at',
        'paid_at',
        'metadata',
        'checkout_session_id',
        'payment_intent_id',
        'provider_created_at',
        'provider_updated_at',
    ];

    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'paid_amount_cents' => 'integer',
            'status' => PaymentStatus::class,
            'reconciliation_status' => ReconciliationStatus::class,
            'paid_at' => 'immutable_datetime',
            'reconciled_at' => 'immutable_datetime',
            'metadata' => 'array',
            'provider_created_at' => 'immutable_datetime',
            'provider_updated_at' => 'immutable_datetime',
        ];
    }

    public function scopeNeedsFinanceReview(Builder $query): Builder
    {
        return $query->where(fn ($issues) => $issues->whereIn('reconciliation_status', [
            ReconciliationStatus::Mismatched, ReconciliationStatus::Flagged, ReconciliationStatus::RequiresResolution,
        ])->orWhereHas('registration', fn ($booking) => $booking->where('resolution_required', true)));
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(PaymentAttempt::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function receipt(): HasOne
    {
        return $this->hasOne(Receipt::class);
    }

    public function isSandbox(): bool
    {
        return in_array($this->environment, ['sandbox', 'test', 'simulated', 'local'], true)
            || in_array($this->provider, ['simulated', 'fake'], true);
    }

    public function isSettled(): bool
    {
        return $this->status === PaymentStatus::Succeeded;
    }

    public function isReconciled(): bool
    {
        return $this->reconciliation_status === ReconciliationStatus::Matched;
    }

    public function formattedAmount(): string
    {
        return 'RM '.number_format($this->amount_cents / 100, 2);
    }

    public function formattedPaidAmount(): string
    {
        $amount = $this->paid_amount_cents ?: $this->amount_cents;

        return 'RM '.number_format($amount / 100, 2);
    }

    public function customerName(): string
    {
        return $this->registration?->company?->name
            ?: ($this->registration?->registrationParticipants?->first()?->participant?->full_name
                ?? $this->registration?->user?->name
                ?? '—');
    }

    public function customerEmail(): string
    {
        return $this->registration?->registrationParticipants?->first()?->participant?->email
            ?? $this->registration?->company?->billing_email
            ?? $this->registration?->user?->email
            ?? '—';
    }

    protected static function booted(): void
    {
        static::creating(function (self $model): void {
            $model->idempotency_key ??= (string) Str::uuid();
            $model->reference ??= 'PAY-'.Str::upper((string) Str::ulid());
        });
    }
}
