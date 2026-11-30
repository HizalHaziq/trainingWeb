<?php

namespace App\Models;

use App\Enums\DeliveryType;
use App\Enums\RegistrationStatus;
use App\Enums\SessionStatus;
use App\Enums\TrainingStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TrainingSession extends DomainModel
{
    protected $fillable = [
        'training_id',
        'venue_id',
        'instructor_id',
        'starts_at',
        'ends_at',
        'timezone',
        'registration_deadline',
        'capacity',
        'fee_cents',
        'online_join_details',
        'status',
        'status_note',
        'attendance_locked_at',
        'attendance_locked_by',
        'evaluation_required',
        'completion_finalized_at',
        'completion_finalized_by',
    ];

    protected $hidden = ['online_join_details', 'status_note'];

    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'registration_deadline' => 'immutable_datetime',
            'capacity' => 'integer',
            'fee_cents' => 'integer',
            'online_join_details' => 'encrypted',
            'status' => SessionStatus::class,
            'attendance_locked_at' => 'datetime',
            'evaluation_required' => 'boolean',
            'completion_finalized_at' => 'immutable_datetime',
        ];
    }

    public function allowsCompletionReview(): bool
    {
        return $this->ends_at->isPast() && ! in_array($this->status, [SessionStatus::Draft, SessionStatus::Cancelled, SessionStatus::Postponed], true);
    }

    public function allowsAttendanceRecording(): bool
    {
        return $this->attendance_locked_at === null && $this->starts_at->lte(now())
            && ! in_array($this->status, [SessionStatus::Draft, SessionStatus::Cancelled, SessionStatus::Postponed], true);
    }

    public function training(): BelongsTo
    {
        return $this->belongsTo(Training::class);
    }

    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }

    public function instructor(): BelongsTo
    {
        return $this->belongsTo(Instructor::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    public function seatReservations(): HasMany
    {
        return $this->hasMany(SeatReservation::class);
    }

    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class);
    }

    /**
     * Historical schema compatibility only; check-in token issuance is retired from active UI.
     */
    public function checkinTokens(): HasMany
    {
        return $this->hasMany(ParticipantCheckinToken::class);
    }

    /**
     * Historical schema compatibility only.
     */
    public function attendanceLockedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'attendance_locked_by');
    }

    public function completionFinalizedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completion_finalized_by');
    }

    public function completionRecords(): HasMany
    {
        return $this->hasMany(TrainingCompletionRecord::class);
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(TrainingEvaluation::class);
    }

    public function confirmedParticipantsCount(): int
    {
        return RegistrationParticipant::query()
            ->whereHas('registration', function (Builder $q) {
                $q->where('training_session_id', $this->id)
                    ->whereIn('status', [RegistrationStatus::Confirmed, RegistrationStatus::Completed]);
            })
            ->count();
    }

    public function isAcceptingRegistrations(int $requestedSeats = 1): bool
    {
        return $this->registrationIneligibilityReason($requestedSeats) === null;
    }

    public function registrationIneligibilityReason(int $requestedSeats = 1): ?string
    {
        if ($this->relationLoaded('training') && $this->training) {
            if ($this->training->status !== TrainingStatus::Published || ($this->training->published_at && $this->training->published_at->isFuture())) {
                return 'This training programme is not published.';
            }
        }

        if ($this->status === SessionStatus::Draft) {
            return 'This session is currently a draft.';
        }

        if ($this->status === SessionStatus::Closed) {
            return 'Registration for this session is closed.';
        }

        if ($this->status === SessionStatus::Cancelled) {
            return 'This session has been cancelled.';
        }

        if ($this->status === SessionStatus::Postponed) {
            return 'This session has been postponed.';
        }

        if ($this->status === SessionStatus::Completed) {
            return 'This session has already ended.';
        }

        if ($this->registration_deadline->isPast()) {
            return 'The registration deadline for this session has passed.';
        }

        if ($this->starts_at->isPast()) {
            return 'This session has already started.';
        }

        $available = $this->availableSeats();
        if ($available <= 0) {
            return 'This session is fully booked.';
        }

        if ($requestedSeats > $available) {
            return "Only {$available} seat(s) remaining for this session.";
        }

        return null;
    }

    public function waitlistEntries(): HasMany
    {
        return $this->hasMany(TrainingWaitlistEntry::class);
    }

    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->where('starts_at', '>', now())
            ->whereIn('status', [SessionStatus::Scheduled, SessionStatus::Open, SessionStatus::Closed]);
    }

    public function scopeWithReservedSeats(Builder $query): Builder
    {
        return $query->withSum(['registrations as reserved_seats' => fn (Builder $query) => $query->occupyingSeats()], 'seat_count');
    }

    public function scopeWithSeatMetrics(Builder $query): Builder
    {
        return $query
            ->withReservedSeats()
            ->withSum([
                'registrations as confirmed_seats' => fn (Builder $q) => $q->whereIn('status', [
                    RegistrationStatus::Confirmed,
                    RegistrationStatus::Completed,
                ]),
            ], 'seat_count')
            ->withCount([
                'registrations as active_registrations_count' => fn (Builder $q) => $q->whereNotIn('status', [
                    RegistrationStatus::Cancelled,
                    RegistrationStatus::Rejected,
                ]),
                'registrations as pending_registrations_count' => fn (Builder $q) => $q->whereIn('status', [
                    RegistrationStatus::Pending,
                    RegistrationStatus::AwaitingApproval,
                    RegistrationStatus::AwaitingPayment,
                ]),
            ]);
    }

    /**
     * Build a reusable correlated subquery calculating seats currently occupied
     * (committed + unexpired holds) for each training_sessions row.
     *
     * @return array{0: string, 1: array<int, mixed>}
     */
    public static function occupiedSeatsSubquerySql(): array
    {
        $sub = Registration::query()
            ->selectRaw('COALESCE(SUM(seat_count), 0)')
            ->whereColumn('registrations.training_session_id', 'training_sessions.id')
            ->occupyingSeats();

        return ['('.$sub->toSql().')', $sub->getBindings()];
    }

    public function scopeOpenForRegistration(Builder $query): Builder
    {
        [$occupiedSql, $bindings] = self::occupiedSeatsSubquerySql();
        $now = now();

        return $query
            ->whereIn('training_sessions.status', [SessionStatus::Open, SessionStatus::Scheduled])
            ->where('training_sessions.starts_at', '>', $now)
            ->where('training_sessions.registration_deadline', '>', $now)
            ->whereRaw("training_sessions.capacity > {$occupiedSql}", $bindings);
    }

    public function scopeClosingSoon(Builder $query, int $days = 3): Builder
    {
        return $query
            ->openForRegistration()
            ->where('training_sessions.registration_deadline', '<=', now()->addDays($days));
    }

    public function scopeFullSessions(Builder $query): Builder
    {
        [$occupiedSql, $bindings] = self::occupiedSeatsSubquerySql();
        $now = now();

        return $query
            ->whereIn('training_sessions.status', [SessionStatus::Open, SessionStatus::Scheduled])
            ->where('training_sessions.starts_at', '>', $now)
            ->where('training_sessions.registration_deadline', '>', $now)
            ->whereRaw("training_sessions.capacity <= {$occupiedSql}", $bindings);
    }

    public function scopeRegistrationClosed(Builder $query): Builder
    {
        $now = now();

        return $query->where(function (Builder $q) use ($now): void {
            $q->where('training_sessions.status', SessionStatus::Closed)
                ->orWhere(function (Builder $expired) use ($now): void {
                    $expired->whereIn('training_sessions.status', [SessionStatus::Open, SessionStatus::Scheduled])
                        ->where(function (Builder $time) use ($now): void {
                            $time->where('training_sessions.registration_deadline', '<=', $now)
                                ->orWhere('training_sessions.starts_at', '<=', $now);
                        });
                });
        });
    }

    public function scopeOrderedBySchedule(Builder $query): Builder
    {
        $nowUtc = now()->utc()->toDateTimeString();

        return $query
            ->orderByRaw('CASE WHEN training_sessions.starts_at >= ? THEN 0 ELSE 1 END ASC', [$nowUtc])
            ->orderByRaw('CASE WHEN training_sessions.starts_at >= ? THEN training_sessions.starts_at END ASC', [$nowUtc])
            ->orderBy('training_sessions.starts_at', 'desc');
    }

    public function displaySchedule(): string
    {
        $timezone = config('training.display_timezone');
        $start = $this->starts_at->timezone($timezone);
        $end = $this->ends_at->timezone($timezone);
        $endFormat = $start->isSameDay($end) ? 'H:i' : 'd M Y, H:i';

        return $start->format('d M Y, H:i').' – '.$end->format($endFormat).' MYT';
    }

    public function displayDate(): string
    {
        $timezone = config('training.display_timezone');
        $start = $this->starts_at->timezone($timezone);
        $end = $this->ends_at->timezone($timezone);

        if ($start->isSameDay($end)) {
            return $start->format('d M Y');
        }

        if ($start->year === $end->year && $start->month === $end->month) {
            return $start->format('d').' – '.$end->format('d M Y');
        }

        if ($start->year === $end->year) {
            return $start->format('d M').' – '.$end->format('d M Y');
        }

        return $start->format('d M Y').' – '.$end->format('d M Y');
    }

    public function displayTime(): string
    {
        return $this->starts_at->timezone(config('training.display_timezone'))->format('H:i').' MYT';
    }

    public function displayTimeRange(): string
    {
        $timezone = config('training.display_timezone');
        $start = $this->starts_at->timezone($timezone);
        $end = $this->ends_at->timezone($timezone);

        return $start->format('H:i').' – '.$end->format('H:i').' MYT';
    }

    public function durationLabel(): string
    {
        $timezone = config('training.display_timezone');
        $start = $this->starts_at->timezone($timezone);
        $end = $this->ends_at->timezone($timezone);

        $calendarDays = (int) $start->startOfDay()->diffInDays($end->startOfDay()) + 1;

        if ($calendarDays > 1) {
            return $calendarDays.' '.Str::plural('day', $calendarDays);
        }

        $minutes = max(0, (int) $start->diffInMinutes($end));

        if ($minutes >= 360) {
            return '1 day';
        }

        if ($minutes >= 60) {
            $hours = rtrim(rtrim(number_format($minutes / 60, 1, '.', ''), '0'), '.');

            return $hours.' '.Str::plural('hour', (float) $hours);
        }

        return $minutes.' '.Str::plural('min', $minutes);
    }

    public function effectiveFeeCents(): int
    {
        return (int) ($this->fee_cents ?? $this->training?->promotional_fee_cents ?? $this->training?->fee_cents ?? 0);
    }

    public function feeLabel(): string
    {
        return 'RM '.number_format($this->effectiveFeeCents() / 100, 2);
    }

    public function locationLabel(): string
    {
        if ($this->venue) {
            return $this->venue->name;
        }

        if ($this->training?->delivery_type === DeliveryType::Online) {
            return 'Online';
        }

        return 'Venue TBA';
    }

    public function reservedSeatsCount(): int
    {
        if (array_key_exists('reserved_seats', $this->attributes)) {
            return (int) ($this->reserved_seats ?? 0);
        }

        return (int) $this->registrations()->occupyingSeats()->sum('seat_count');
    }

    public function confirmedSeatsCount(): int
    {
        if (array_key_exists('confirmed_seats', $this->attributes)) {
            return (int) ($this->confirmed_seats ?? 0);
        }

        return (int) $this->registrations()
            ->whereIn('status', [RegistrationStatus::Confirmed, RegistrationStatus::Completed])
            ->sum('seat_count');
    }

    public function heldSeatsCount(): int
    {
        return max(0, $this->reservedSeatsCount() - $this->confirmedSeatsCount());
    }

    public function availableSeats(): int
    {
        return max(0, $this->capacity - $this->reservedSeatsCount());
    }

    public function seatsSummaryLabel(): string
    {
        if ($this->capacity <= 0) {
            return $this->availableSeats().' available';
        }

        return $this->availableSeats().' / '.$this->capacity.' available';
    }

    /**
     * Derive a clear operational status strictly from existing session status,
     * deadline, schedule timestamps, and seat availability rules.
     *
     * @return array{key: string, label: string, color: string}
     */
    public function operationalStatus(): array
    {
        return match ($this->status) {
            SessionStatus::Draft => ['key' => 'draft', 'label' => 'Draft', 'color' => 'gray'],
            SessionStatus::Cancelled => ['key' => 'cancelled', 'label' => 'Cancelled', 'color' => 'danger'],
            SessionStatus::Postponed => ['key' => 'postponed', 'label' => 'Postponed', 'color' => 'warning'],
            SessionStatus::Completed => ['key' => 'completed', 'label' => 'Completed', 'color' => 'info'],
            SessionStatus::Closed => ['key' => 'registration_closed', 'label' => 'Registration Closed', 'color' => 'warning'],
            SessionStatus::Open, SessionStatus::Scheduled => $this->resolveActiveSessionOperationalStatus(),
        };
    }

    /**
     * @return array{key: string, label: string, color: string}
     */
    private function resolveActiveSessionOperationalStatus(): array
    {
        if ($this->starts_at->isPast()) {
            return ['key' => 'registration_closed', 'label' => 'Registration Closed', 'color' => 'gray'];
        }

        if ($this->registration_deadline->isPast()) {
            return ['key' => 'registration_closed', 'label' => 'Registration Closed', 'color' => 'warning'];
        }

        if ($this->availableSeats() <= 0) {
            return ['key' => 'full', 'label' => 'Full', 'color' => 'danger'];
        }

        if ($this->registration_deadline->lte(now()->addDays(3))) {
            return ['key' => 'closing_soon', 'label' => 'Closing Soon', 'color' => 'warning'];
        }

        if ($this->status === SessionStatus::Scheduled) {
            return ['key' => 'upcoming', 'label' => 'Upcoming', 'color' => 'info'];
        }

        return ['key' => 'open_for_registration', 'label' => 'Open for Registration', 'color' => 'success'];
    }

    protected static function booted(): void
    {
        static::saving(function (self $session): void {
            if ($session->exists && $session->isDirty('capacity')) {
                $reserved = (int) self::withReservedSeats()->findOrFail($session->id)->reserved_seats;
                if ($session->capacity < $reserved) {
                    throw ValidationException::withMessages([
                        'capacity' => 'Seat capacity cannot be lower than existing reservations.',
                    ]);
                }
            }
        });
    }
}
