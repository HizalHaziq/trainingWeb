<?php

namespace App\Models;

use App\Enums\DeliveryType;
use App\Enums\TrainingStatus;
use App\Support\PublicMedia;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Training extends DomainModel
{
    use SoftDeletes;

    protected $fillable = [
        'public_id',
        'training_category_id',
        'title',
        'slug',
        'short_description',
        'description',
        'objectives',
        'learning_outcomes',
        'target_participants',
        'prerequisites',
        'duration_minutes',
        'fee_cents',
        'promotional_fee_cents',
        'currency',
        'thumbnail_path',
        'cover_path',
        'brochure_path',
        'delivery_type',
        'default_capacity',
        'registration_instructions',
        'status',
        'published_at',
        'is_featured',
        'is_demo',
        'min_attendance_percentage',
        'has_assessment',
        'passing_score',
        'certificate_validity_months',
        'signatory_name',
        'signatory_title',
        'certificate_heading',
    ];

    protected function casts(): array
    {
        return [
            'duration_minutes' => 'integer',
            'fee_cents' => 'integer',
            'promotional_fee_cents' => 'integer',
            'default_capacity' => 'integer',
            'published_at' => 'immutable_datetime',
            'status' => TrainingStatus::class,
            'delivery_type' => DeliveryType::class,
            'is_featured' => 'boolean',
            'is_demo' => 'boolean',
            'min_attendance_percentage' => 'decimal:2',
            'has_assessment' => 'boolean',
            'passing_score' => 'decimal:2',
            'certificate_validity_months' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(TrainingCategory::class, 'training_category_id');
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(TrainingSession::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(TrainingImage::class);
    }

    public function banners(): HasMany
    {
        return $this->hasMany(Banner::class);
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', TrainingStatus::Published)
            ->where(fn (Builder $query) => $query->whereNull('published_at')->orWhere('published_at', '<=', now()))
            ->whereHas('category', fn (Builder $query) => $query->where('is_active', true));
    }

    public function scopeWithPublicSessions(Builder $query, ?string $city = null): Builder
    {
        return $query->with(['category', 'sessions' => fn ($query) => $query->upcoming()
            ->when($city, fn ($query) => $query->whereHas('venue', fn ($query) => $query->where('city', $city)))
            ->withReservedSeats()->with(['venue', 'instructor' => fn ($query) => $query->publicProfile()])->orderBy('starts_at')]);
    }

    public function durationLabel(): string
    {
        if ($this->duration_minutes >= 480 && $this->duration_minutes % 480 === 0) {
            $days = (int) ($this->duration_minutes / 480);

            return $days.' '.Str::plural('day', $days);
        }

        $hours = rtrim(rtrim(number_format($this->duration_minutes / 60, 2, '.', ''), '0'), '.');

        return $hours.' '.Str::plural('hour', (float) $hours);
    }

    public function feeLabel(?int $fee = null): string
    {
        return 'RM '.number_format(($fee ?? $this->promotional_fee_cents ?? $this->fee_cents) / 100, 2);
    }

    public function thumbnailUrl(): string
    {
        return PublicMedia::url($this->thumbnail_path);
    }

    public function coverUrl(): string
    {
        return PublicMedia::url($this->cover_path ?? $this->thumbnail_path);
    }

    protected static function booted(): void
    {
        static::creating(function (self $model): void {
            $model->public_id ??= (string) Str::uuid();
        });

        static::saving(function (self $model): void {
            if ($model->status === TrainingStatus::Published && $model->published_at === null) {
                $model->published_at = now();
            }
        });
    }
}
