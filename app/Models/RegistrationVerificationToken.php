<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RegistrationVerificationToken extends Model
{
    protected $fillable = [
        'email',
        'token',
        'expires_at',
        'used_at',
        'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'immutable_datetime',
            'used_at' => 'immutable_datetime',
        ];
    }

    public function isValid(): bool
    {
        return $this->used_at === null && $this->expires_at->isFuture();
    }
}
