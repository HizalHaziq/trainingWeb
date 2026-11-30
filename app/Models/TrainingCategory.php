<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class TrainingCategory extends DomainModel
{
    protected $fillable = ['name', 'slug', 'description', 'image_path', 'icon', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function trainings(): HasMany
    {
        return $this->hasMany(Training::class);
    }
}
