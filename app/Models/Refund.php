<?php

namespace App\Models;

use App\Enums\RefundStatus;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Refund extends DomainModel
{
    protected $fillable = [
        'payment_id',
        'authorized_by',
        'reference',
        'idempotency_key',
        'amount_cents',
        'status',
        'reason',
        'bank_code',
        'bank_account_number',
        'payee_name',
        'provider_refund_id',
        'disbursed_at',
        'disbursed_by',
        'staff_notes',
        'provider_status',
        'provider_updated_at',
    ];

    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'status' => RefundStatus::class,
            'disbursed_at' => 'immutable_datetime',
            'provider_updated_at' => 'immutable_datetime',
        ];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function authorizedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'authorized_by');
    }

    public function disbursedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disbursed_by');
    }

    protected static function booted(): void
    {
        static::creating(function (self $model): void {
            $model->idempotency_key ??= (string) Str::uuid();
            $model->reference ??= 'REF-'.Str::upper((string) Str::ulid());
        });
    }
}
