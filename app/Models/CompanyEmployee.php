<?php

namespace App\Models;

use App\Enums\CompanyEmployeeStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class CompanyEmployee extends DomainModel
{
    protected $fillable = [
        'company_id',
        'participant_id',
        'employee_code',
        'department',
        'job_title',
        'work_email',
        'work_phone',
        'status',
        'started_at',
        'ended_at',
        'removed_by_user_id',
        'removal_reason',
        'restored_by_user_id',
        'restored_at',
        'created_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'status' => CompanyEmployeeStatus::class,
            'started_at' => 'immutable_date',
            'ended_at' => 'immutable_datetime',
            'restored_at' => 'immutable_datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function participant(): BelongsTo
    {
        return $this->belongsTo(Participant::class);
    }

    public function removedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'removed_by_user_id');
    }

    public function restoredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'restored_by_user_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function scopeForCompany(Builder $query, int $companyId): Builder
    {
        return $query->where('company_employees.company_id', $companyId);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('company_employees.status', CompanyEmployeeStatus::Active->value);
    }

    public function scopeFormer(Builder $query): Builder
    {
        return $query->where('company_employees.status', CompanyEmployeeStatus::Former->value);
    }

    public function isActive(): bool
    {
        return $this->status === CompanyEmployeeStatus::Active;
    }

    public function isFormer(): bool
    {
        return $this->status === CompanyEmployeeStatus::Former;
    }

    /**
     * Older roster additions recorded whether MIROS supplied a pre-existing profile.
     * Only a profile created with this roster entry is evidence of its submitted identity.
     */
    public function rosterProfileOrigin(): MorphOne
    {
        return $this->morphOne(AuditLog::class, 'subject')
            ->where('event', 'company_employee.added')
            ->where('metadata->reused_global_participant', false);
    }

    public function hasRosterProfile(): bool
    {
        $origin = $this->getAttribute('roster_profile_origin_exists') ?? $this->rosterProfileOrigin()->exists();

        return $origin && $this->participant?->company_id === $this->company_id
            && $this->participant->user_id === null;
    }

    public function canEditRosterIdentity(): bool
    {
        return $this->hasRosterProfile()
            && ! $this->participant->companyEmployments()->where('company_id', '!=', $this->company_id)->exists()
            && ! $this->participant->registrations()->where(function (Builder $query): void {
                $query->whereNull('registrations.company_id')->orWhere('registrations.company_id', '!=', $this->company_id)
                    ->orWhere('registrations.sponsorship', '!=', 'company');
            })->exists();
    }

    public function displayName(): string
    {
        return $this->hasRosterProfile() ? $this->participant->full_name : ($this->work_email ?: 'Employee record');
    }

    public function displayEmail(): string
    {
        return (string) $this->work_email;
    }

    public function displayPhone(): ?string
    {
        return $this->work_phone;
    }

    public function displayJobTitle(): ?string
    {
        return $this->job_title;
    }
}
