<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'event', 'subject_type', 'subject_id', 'metadata'];

    protected function casts(): array
    {
        return ['metadata' => 'array', 'created_at' => 'immutable_datetime'];
    }

    public function scopePendingScheduleFollowUp(Builder $query): Builder
    {
        return $query->where('subject_type', TrainingSession::class)->where('event', 'session.schedule_changed')
            ->whereJsonLength('metadata->affected_registration_ids', '>', 0)
            ->whereNotExists(fn ($done) => $done->from('audit_logs as completed')->selectRaw('1')
                ->where('completed.event', 'session.follow_up_completed')->where('completed.subject_type', self::class)
                ->whereColumn('completed.subject_id', 'audit_logs.id'));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Audit records are append-only.'));
        static::deleting(fn () => throw new \LogicException('Audit records are append-only.'));
    }
}
