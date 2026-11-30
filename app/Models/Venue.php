<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class Venue extends DomainModel
{
    protected $fillable = ['name', 'address', 'city', 'state', 'postal_code', 'type', 'contact_name', 'contact_email', 'contact_phone', 'capacity', 'is_active'];

    protected $hidden = ['contact_name', 'contact_email', 'contact_phone'];

    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(TrainingSession::class, 'venue_id');
    }
}
