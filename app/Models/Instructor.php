<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Instructor extends DomainModel
{
    protected $fillable = ['name', 'professional_title', 'specialization', 'email', 'phone', 'biography', 'photo_path', 'is_active'];

    protected $hidden = ['email', 'phone'];

    public function scopePublicProfile(Builder $query): Builder
    {
        return $query->where('is_active', true)->select(['id', 'name', 'professional_title', 'specialization', 'biography', 'photo_path', 'is_active']);
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(TrainingSession::class, 'instructor_id');
    }
}
