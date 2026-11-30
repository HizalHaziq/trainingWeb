<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Schema;

class RegistrationParticipant extends DomainModel
{
    protected $fillable = [
        'registration_id', 'participant_id', 'fee_cents', 'withdrawal_requested_at',
        'withdrawal_declined_at', 'withdrawal_reason', 'withdrawn_at',
    ];

    private static bool $withdrawalSchemaReady = false;

    public static function supportsWithdrawal(): bool
    {
        return self::$withdrawalSchemaReady = self::$withdrawalSchemaReady || Schema::hasColumn('registration_participants', 'withdrawn_at');
    }

    public function scopeNotWithdrawn(Builder $query): Builder
    {
        return self::supportsWithdrawal() ? $query->whereNull('registration_participants.withdrawn_at') : $query;
    }

    protected function casts(): array
    {
        return [
            'fee_cents' => 'integer',
            'withdrawal_requested_at' => 'immutable_datetime',
            'withdrawal_declined_at' => 'immutable_datetime',
            'withdrawn_at' => 'immutable_datetime',
        ];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    public function participant(): BelongsTo
    {
        return $this->belongsTo(Participant::class);
    }

    public function attendance(): HasOne
    {
        return $this->hasOne(AttendanceRecord::class);
    }

    public function checkinToken(): HasOne
    {
        return $this->hasOne(ParticipantCheckinToken::class);
    }

    public function certificate(): HasOne
    {
        return $this->hasOne(Certificate::class);
    }

    public function completionRecord(): HasOne
    {
        return $this->hasOne(TrainingCompletionRecord::class);
    }

    public function evaluation(): HasOne
    {
        return $this->hasOne(TrainingEvaluation::class);
    }
}
