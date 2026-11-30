<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentTransaction extends DomainModel
{
    protected $fillable = ['payment_id', 'provider', 'provider_event_id', 'type', 'amount_cents', 'currency', 'payload_hash', 'processed_at'];

    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'processed_at' => 'immutable_datetime',
        ];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}
