<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompanyRecoveryRequest extends DomainModel
{
    protected $fillable = [
        'company_id',
        'company_coordinator_id',
        'submitted_identifier',
        'submitted_company_name',
        'requester_name',
        'contact_phone',
        'reason',
        'status',
        'handled_by',
        'handled_at',
        'staff_notes',
    ];

    protected function casts(): array
    {
        return [
            'handled_at' => 'immutable_datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function coordinator(): BelongsTo
    {
        return $this->belongsTo(CompanyCoordinator::class, 'company_coordinator_id');
    }

    public function handledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}
