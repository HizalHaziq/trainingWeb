<?php

namespace App\Models;

use App\Enums\AttendanceStatus;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AttendanceRecord extends DomainModel
{
    protected $fillable = [
        'registration_participant_id',
        'training_session_id',
        'recorded_by',
        'status',
        'check_in_method',
        'recorded_at',
        'checked_in_at',
        'notes',
        'is_locked',
        'override_reason',
    ];

    protected function casts(): array
    {
        return [
            'status' => AttendanceStatus::class,
            'recorded_at' => 'immutable_datetime',
            'checked_in_at' => 'datetime',
            'is_locked' => 'boolean',
        ];
    }

    public function registrationParticipant(): BelongsTo
    {
        return $this->belongsTo(RegistrationParticipant::class);
    }

    public function trainingSession(): BelongsTo
    {
        return $this->belongsTo(TrainingSession::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(AttendanceHistory::class)->latest();
    }
}
