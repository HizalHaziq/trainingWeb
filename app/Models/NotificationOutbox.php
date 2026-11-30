<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotificationOutbox extends Model
{
    protected $table = 'notification_outbox';

    protected $fillable = [
        'recipient_email',
        'notification_type',
        'subject',
        'payload',
        'status',
        'error_message',
        'sent_at',
        'attempts',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'sent_at' => 'immutable_datetime',
            'attempts' => 'integer',
        ];
    }
}
