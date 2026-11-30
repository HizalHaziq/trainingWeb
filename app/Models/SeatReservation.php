<?php

namespace App\Models;

use App\Enums\ReservationStatus;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SeatReservation extends DomainModel
{
    protected $fillable = [
        'registration_id',
        'training_session_id',
        'seat_count',
        'status',
        'expires_at',
        'committed_at',
        'released_at',
        'release_reason',
    ];

    protected function casts(): array
    {
        return [
            'seat_count' => 'integer',
            'status' => ReservationStatus::class,
            'expires_at' => 'immutable_datetime',
            'committed_at' => 'immutable_datetime',
            'released_at' => 'immutable_datetime',
        ];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(TrainingSession::class, 'training_session_id');
    }
}
