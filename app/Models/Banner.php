<?php

namespace App\Models;

use App\Rules\SafePublicUrl;
use App\Support\PublicMedia;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Banner extends DomainModel
{
    protected $fillable = ['training_id', 'title', 'description', 'image_path', 'alt_text', 'cta_label', 'cta_url', 'sort_order', 'is_active', 'starts_at', 'expires_at', 'is_demo'];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
            'starts_at' => 'immutable_datetime',
            'expires_at' => 'immutable_datetime',
            'is_demo' => 'boolean',
        ];
    }

    public function training(): BelongsTo
    {
        return $this->belongsTo(Training::class);
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(fn (Builder $query) => $query->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn (Builder $query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->where(fn (Builder $query) => $query->whereNull('training_id')->orWhereHas('training', fn (Builder $query) => $query->published()));
    }

    public function imageUrl(): string
    {
        return PublicMedia::url($this->image_path);
    }

    public function actionUrl(): ?string
    {
        if ($this->training !== null) {
            return route('trainings.show', $this->training->slug);
        }

        return SafePublicUrl::allows($this->cta_url) ? $this->cta_url : null;
    }
}
