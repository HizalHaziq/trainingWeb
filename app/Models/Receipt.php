<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Receipt extends DomainModel
{
    protected $fillable = [
        'payment_id',
        'registration_id',
        'number',
        'file_path',
        'is_sandbox',
        'subtotal_cents',
        'tax_cents',
        'total_cents',
        'issued_at',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'is_sandbox' => 'boolean',
            'subtotal_cents' => 'integer',
            'tax_cents' => 'integer',
            'total_cents' => 'integer',
            'issued_at' => 'immutable_datetime',
            'metadata' => 'array',
        ];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }
}
