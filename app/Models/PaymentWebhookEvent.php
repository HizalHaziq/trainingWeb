<?php

namespace App\Models;

class PaymentWebhookEvent extends DomainModel
{
    protected $fillable = [
        'provider',
        'provider_event_id',
        'provider_bill_id',
        'event_type',
        'payload',
        'raw_body',
        'signature',
        'signature_valid',
        'processed',
        'processing_error',
        'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'signature_valid' => 'boolean',
            'processed' => 'boolean',
        ];
    }
}
