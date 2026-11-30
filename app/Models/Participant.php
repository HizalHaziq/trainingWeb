<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Facades\DB;

class Participant extends DomainModel
{
    protected $fillable = [
        'user_id',
        'company_id',
        'full_name',
        'email',
        'phone',
        'id_number',
        'job_title',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function registrationParticipants(): HasMany
    {
        return $this->hasMany(RegistrationParticipant::class);
    }

    public function companyEmployments(): HasMany
    {
        return $this->hasMany(CompanyEmployee::class);
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    public function registrations(): HasManyThrough
    {
        return $this->hasManyThrough(
            Registration::class,
            RegistrationParticipant::class,
            'participant_id',
            'id',
            'id',
            'registration_id'
        );
    }

    public function attendances(): HasManyThrough
    {
        return $this->hasManyThrough(
            AttendanceRecord::class,
            RegistrationParticipant::class,
            'participant_id',
            'registration_participant_id',
            'id',
            'id'
        );
    }

    public function maskedIdNumber(): ?string
    {
        if (empty($this->id_number)) {
            return null;
        }

        $length = strlen($this->id_number);
        if ($length <= 4) {
            return str_repeat('*', $length);
        }

        $visible = substr($this->id_number, -4);

        return str_repeat('*', max(4, $length - 4)).'-'.$visible;
    }

    public function scopeWithDuplicateCounts(Builder $query): Builder
    {
        return $query->addSelect('participants.*')->selectSub(
            DB::table('participants as duplicate_email')->selectRaw('COUNT(*)')
                ->whereRaw('duplicate_email.email <=> participants.email')->whereColumn('duplicate_email.id', '!=', 'participants.id'),
            'duplicate_email_count'
        )->selectSub(
            DB::table('participants as duplicate_id')->selectRaw('COUNT(*)')
                ->whereColumn('duplicate_id.id_number', 'participants.id_number')->whereColumn('duplicate_id.id', '!=', 'participants.id')
                ->whereNotNull('participants.id_number')->whereNotIn('participants.id_number', ['', '0']),
            'duplicate_id_count'
        );
    }

    /** @return array{has_duplicates: bool, duplicate_email_count: int, duplicate_id_count: int} */
    public function findDuplicates(): array
    {
        if (array_key_exists('duplicate_email_count', $this->attributes) && array_key_exists('duplicate_id_count', $this->attributes)) {
            return [
                'has_duplicates' => (int) $this->duplicate_email_count > 0 || (int) $this->duplicate_id_count > 0,
                'duplicate_email_count' => (int) $this->duplicate_email_count,
                'duplicate_id_count' => (int) $this->duplicate_id_count,
            ];
        }
        $duplicateEmail = self::where('email', $this->email)
            ->where('id', '!=', $this->id)
            ->count();

        $duplicateId = ! empty($this->id_number)
            ? self::where('id_number', $this->id_number)->where('id', '!=', $this->id)->count()
            : 0;

        return [
            'has_duplicates' => ($duplicateEmail > 0 || $duplicateId > 0),
            'duplicate_email_count' => $duplicateEmail,
            'duplicate_id_count' => $duplicateId,
        ];
    }
}
