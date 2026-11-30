<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class TrainingWaitlistEntry extends DomainModel
{
    protected $fillable = ['user_id', 'company_id', 'owner_key', 'quantity', 'offered_at', 'offer_expires_at'];

    public static function isAvailable(): bool
    {
        return Schema::hasTable('training_waitlist_entries');
    }

    protected function casts(): array
    {
        return ['offered_at' => 'immutable_datetime', 'offer_expires_at' => 'immutable_datetime'];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(TrainingSession::class, 'training_session_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
