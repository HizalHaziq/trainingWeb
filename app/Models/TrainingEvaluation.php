<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class TrainingEvaluation extends DomainModel
{
    protected $fillable = [
        'token',
        'training_session_id',
        'registration_participant_id',
        'overall_rating',
        'trainer_rating',
        'content_rating',
        'materials_rating',
        'facilities_rating',
        'organization_rating',
        'usefulness_rating',
        'feedback_text',
        'suggestions_text',
        'is_anonymous',
        'submitted_at',
        'ip_address',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'overall_rating' => 'integer',
            'trainer_rating' => 'integer',
            'content_rating' => 'integer',
            'materials_rating' => 'integer',
            'facilities_rating' => 'integer',
            'organization_rating' => 'integer',
            'usefulness_rating' => 'integer',
            'is_anonymous' => 'boolean',
            'submitted_at' => 'immutable_datetime',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(TrainingSession::class, 'training_session_id');
    }

    public function registrationParticipant(): BelongsTo
    {
        return $this->belongsTo(RegistrationParticipant::class);
    }

    public function averageRating(): float
    {
        $ratings = [
            $this->overall_rating,
            $this->trainer_rating,
            $this->content_rating,
            $this->materials_rating,
            $this->facilities_rating,
            $this->organization_rating,
            $this->usefulness_rating,
        ];

        return round(array_sum($ratings) / count($ratings), 2);
    }

    public function isSubmitted(): bool
    {
        return $this->submitted_at !== null;
    }

    protected static function booted(): void
    {
        static::creating(function (self $model): void {
            $model->token ??= Str::random(40);
        });
    }
}
