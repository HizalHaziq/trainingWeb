<?php

namespace App\Models;

use App\Enums\PaymentAttemptStatus;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class PaymentAttempt extends DomainModel
{
    protected $fillable = [
        'registration_id',
        'payment_id',
        'reference',
        'provider',
        'bill_id',
        'bill_url',
        'amount_cents',
        'currency',
        'status',
        'environment',
        'error_message',
        'ip_address',
        'expires_at',
        'completed_at',
        'checkout_session_id',
        'payment_intent_id',
        'provider_expires_at',
    ];

    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'status' => PaymentAttemptStatus::class,
            'expires_at' => 'immutable_datetime',
            'completed_at' => 'immutable_datetime',
            'provider_expires_at' => 'immutable_datetime',
        ];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isCompleted(): bool
    {
        return in_array($this->status, [PaymentAttemptStatus::Paid, PaymentAttemptStatus::Failed, PaymentAttemptStatus::Cancelled, PaymentAttemptStatus::Expired], true);
    }

    protected static function booted(): void
    {
        static::creating(function (self $model): void {
            $model->reference ??= 'ATT-'.Str::upper((string) Str::ulid());
        });
    }
}
