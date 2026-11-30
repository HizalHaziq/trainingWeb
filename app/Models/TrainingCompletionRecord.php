<?php

namespace App\Models;

use App\Enums\TrainingCompletionStatus;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class TrainingCompletionRecord extends DomainModel
{
    protected $fillable = [
        'training_session_id',
        'registration_participant_id',
        'status',
        'attendance_percentage',
        'assessment_score',
        'assessment_passed',
        'financial_cleared',
        'clearance_type',
        'is_eligible_for_certificate',
        'eligibility_notes',
        'exception_reason',
        'approved_by',
        'approved_at',
        'is_locked',
        'locked_at',
        'locked_by',
        'reopened_at',
        'reopened_by',
        'reopen_reason',
    ];

    protected function casts(): array
    {
        return [
            'status' => TrainingCompletionStatus::class,
            'attendance_percentage' => 'decimal:2',
            'assessment_score' => 'decimal:2',
            'assessment_passed' => 'boolean',
            'financial_cleared' => 'boolean',
            'is_eligible_for_certificate' => 'boolean',
            'is_locked' => 'boolean',
            'approved_at' => 'immutable_datetime',
            'locked_at' => 'immutable_datetime',
            'reopened_at' => 'immutable_datetime',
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

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function lockedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'locked_by');
    }

    public function reopenedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reopened_by');
    }

    public function certificate(): HasOne
    {
        return $this->hasOne(Certificate::class, 'training_completion_record_id');
    }

    public function isApproved(): bool
    {
        return $this->approved_at !== null && $this->approved_by !== null;
    }

    public function isCompleted(): bool
    {
        return $this->status === TrainingCompletionStatus::Completed;
    }

    public function isLocked(): bool
    {
        return $this->is_locked;
    }
}
