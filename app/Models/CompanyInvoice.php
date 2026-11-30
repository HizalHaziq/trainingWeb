<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompanyInvoice extends DomainModel
{
    protected $fillable = [
        'registration_id', 'payment_id', 'number', 'status', 'quantity', 'unit_cents',
        'total_cents', 'currency', 'billing_snapshot', 'training_title', 'session_starts_at',
        'issued_at', 'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'billing_snapshot' => 'array',
            'session_starts_at' => 'immutable_datetime',
            'issued_at' => 'immutable_datetime',
            'paid_at' => 'immutable_datetime',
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
}
