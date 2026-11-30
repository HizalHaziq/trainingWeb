<?php

namespace App\Filament\Resources\TrainingSessions;

use App\Actions\DuplicateTrainingSession;
use App\Actions\UpdateTrainingSessionSchedule;
use App\Enums\SessionStatus;
use App\Filament\Resources\Trainings\TrainingResource;
use App\Filament\Resources\TrainingSessions\Pages\CreateTrainingSession;
use App\Filament\Resources\TrainingSessions\Pages\EditTrainingSession;
use App\Filament\Resources\TrainingSessions\Pages\ListTrainingSessions;
use App\Filament\Resources\TrainingSessions\Pages\ViewTrainingSession;
use App\Filament\Resources\TrainingSessions\RelationManagers\RegistrationsRelationManager;
use App\Filament\Resources\TrainingSessions\RelationManagers\WaitlistRelationManager;
use App\Models\Training;
use App\Models\TrainingSession;
use App\Models\Venue;
use App\Support\Myr;
use BackedEnum;
use Carbon\CarbonImmutable;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\Indicator;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use UnitEnum;

class TrainingSessionResource extends Resource
{
    protected static ?string $model = TrainingSession::class;

    protected static ?string $slug = 'training-sessions';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Training Management';

    protected static ?string $navigationLabel = 'Training Sessions';

    protected static ?string $modelLabel = 'training session';

    protected static ?string $pluralModelLabel = 'Training Sessions';

    protected static ?int $navigationSort = 2;

    public static function getNavigationBadge(): ?string
    {
        if (! (auth()->user()?->can('sessions.view') ?? false)) {
            return null;
        }

        $count = TrainingSession::upcoming()->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'info';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Training Programme')
                ->description('Select the MIROS training programme that this session will deliver.')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    Select::make('training_id')
                        ->label('Training programme')
                        ->relationship('training', 'title')
                        ->searchable()
                        ->preload()
                        ->required()
                        ->live()
                        ->afterStateUpdated(function (?string $state, Set $set, Get $get): void {
                            if ($state && blank($get('capacity'))) {
                                $defaultCap = Training::whereKey((int) $state)->value('default_capacity');
                                if ($defaultCap) {
                                    $set('capacity', $defaultCap);
                                }
                            }
                        })
                        ->helperText('Programme fee, default capacity, and delivery details are inherited automatically unless overridden below.')
                        ->columnSpanFull(),
                    TextEntry::make('programme_summary')
                        ->label('Programme overview')
                        ->columnSpanFull()
                        ->visible(fn (Get $get): bool => filled($get('training_id')))
                        ->state(function (Get $get): string {
                            $trainingId = $get('training_id');
                            if (blank($trainingId)) {
                                return '—';
                            }

                            $training = Training::with('category')->find((int) $trainingId);
                            if (! $training) {
                                return '—';
                            }

                            return collect([
                                $training->category?->name,
                                ucfirst($training->delivery_type->value).' delivery',
                                'Standard duration: '.$training->durationLabel(),
                                'Standard fee: '.$training->feeLabel(),
                                'Default seats: '.$training->default_capacity,
                            ])->filter()->implode(' · ');
                        }),
                ]),

            Section::make('Session Schedule')
                ->description('Set the start and end date and time. All training schedules are displayed in Malaysia Time (MYT).')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    DateTimePicker::make('starts_at')
                        ->label('Start date & time (MYT)')
                        ->timezone(config('training.display_timezone'))
                        ->seconds(false)
                        ->required()
                        ->live()
                        ->helperText('First day start date and time (e.g. 09:00 AM).'),
                    DateTimePicker::make('ends_at')
                        ->label('End date & time (MYT)')
                        ->timezone(config('training.display_timezone'))
                        ->seconds(false)
                        ->after('starts_at')
                        ->required()
                        ->live()
                        ->helperText('For multi-day training, select the final day and closing time.'),
                    TextEntry::make('display_timezone_info')
                        ->label('Time zone')
                        ->state('Malaysia Time (MYT · Asia/Kuala_Lumpur)'),
                    TextEntry::make('calculated_duration')
                        ->label('Calculated duration')
                        ->state(function (Get $get): string {
                            $startRaw = $get('starts_at');
                            $endRaw = $get('ends_at');

                            if (blank($startRaw) || blank($endRaw)) {
                                return 'Calculated automatically once start and end dates are set';
                            }

                            try {
                                $appTz = config('app.timezone', 'UTC');
                                $tz = config('training.display_timezone');
                                $start = CarbonImmutable::parse((string) $startRaw, $appTz)->timezone($tz);
                                $end = CarbonImmutable::parse((string) $endRaw, $appTz)->timezone($tz);

                                if ($end->lessThanOrEqualTo($start)) {
                                    return 'End date & time must be after start date & time';
                                }

                                $days = (int) $start->startOfDay()->diffInDays($end->startOfDay()) + 1;
                                if ($days > 1) {
                                    return $days.' '.Str::plural('day', $days).' ('.$start->format('d M Y').' – '.$end->format('d M Y').')';
                                }

                                $minutes = (int) $start->diffInMinutes($end);
                                if ($minutes >= 360) {
                                    return '1 day ('.$start->format('H:i').' – '.$end->format('H:i').' MYT)';
                                }

                                $hours = rtrim(rtrim(number_format($minutes / 60, 1, '.', ''), '0'), '.');

                                return $hours.' '.Str::plural('hour', (float) $hours);
                            } catch (\Throwable) {
                                return '—';
                            }
                        }),
                ]),

            Section::make('Location & Trainer')
                ->description('Assign the training venue and lead trainer. Leave venue blank for online or to-be-announced sessions.')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    Select::make('venue_id')
                        ->label('Training venue / location')
                        ->relationship(
                            'venue',
                            'name',
                            modifyQueryUsing: fn ($query, ?TrainingSession $record) => $query->where(
                                fn ($query) => $query->where('is_active', true)->when($record?->venue_id, fn ($query, $id) => $query->orWhereKey($id))
                            )
                        )
                        ->getOptionLabelFromRecordUsing(fn (Venue $record): string => $record->city ? "{$record->name} ({$record->city})" : $record->name)
                        ->searchable(['name', 'city'])
                        ->preload()
                        ->placeholder('Online or venue to be announced')
                        ->helperText('Choose an active venue or click + to add a new location.')
                        ->createOptionForm([
                            TextInput::make('name')->label('Venue name')->required()->maxLength(255),
                            TextInput::make('city')->label('City')->required()->maxLength(255),
                            TextInput::make('state')->label('State')->maxLength(255),
                            Textarea::make('address')->label('Full address')->maxLength(2000),
                            TextInput::make('capacity')->label('Room capacity')->integer()->minValue(1)->maxValue(100000),
                        ])
                        ->createOptionUsing(function (array $data): int {
                            Gate::authorize('create', Venue::class);

                            return Venue::create($data)->id;
                        })
                        ->createOptionAction(fn ($action) => $action->visible(fn (): bool => auth()->user()?->can('create', Venue::class) ?? false)),
                    Select::make('instructor_id')
                        ->label('Assigned trainer / instructor')
                        ->relationship(
                            'instructor',
                            'name',
                            modifyQueryUsing: fn ($query, ?TrainingSession $record) => $query->where(
                                fn ($query) => $query->where('is_active', true)->when($record?->instructor_id, fn ($query, $id) => $query->orWhereKey($id))
                            )
                        )
                        ->searchable()
                        ->preload()
                        ->placeholder('To be assigned')
                        ->helperText('Optional. Displayed to staff and on session details.'),
                ]),

            Section::make('Capacity and Registration')
                ->description('Configure seat limits and the registration closing deadline. Capacity cannot be reduced below existing reservations.')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('capacity')
                        ->label('Maximum seats')
                        ->integer()
                        ->minValue(1)
                        ->maxValue(100000)
                        ->default(20)
                        ->required()
                        ->helperText('The maximum number of participants who may register for this session.')
                        ->rule(fn (?TrainingSession $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                            if ($record && (int) $value < (int) TrainingSession::withReservedSeats()->findOrFail($record->id)->reserved_seats) {
                                $fail('Maximum seats cannot be lower than existing reservations.');
                            }
                        }),
                    DateTimePicker::make('registration_deadline')
                        ->label('Registration closing date & time (MYT)')
                        ->timezone(config('training.display_timezone'))
                        ->seconds(false)
                        ->beforeOrEqual('starts_at')
                        ->required()
                        ->helperText('Registrations will close according to the configured session deadline.'),
                    TextEntry::make('current_availability_summary')
                        ->label('Current seat availability (read-only)')
                        ->columnSpanFull()
                        ->visible(fn (?TrainingSession $record): bool => $record !== null)
                        ->state(function (?TrainingSession $record): string {
                            if (! $record) {
                                return '—';
                            }

                            $fresh = TrainingSession::withSeatMetrics()->find($record->id) ?? $record;

                            return sprintf(
                                '%d available of %d seats (%d confirmed · %d active holds)',
                                $fresh->availableSeats(),
                                $fresh->capacity,
                                $fresh->confirmedSeatsCount(),
                                $fresh->heldSeatsCount()
                            );
                        }),
                ]),

            Section::make('Pricing')
                ->description('By default this session charges the selected programme’s authoritative fee in Malaysian Ringgit (MYR).')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextEntry::make('programme_fee_reference')
                        ->label('Standard programme fee')
                        ->state(function (Get $get): string {
                            $trainingId = $get('training_id');
                            if (blank($trainingId)) {
                                return 'Select a training programme to view its standard fee';
                            }

                            $training = Training::find((int) $trainingId);
                            if (! $training) {
                                return '—';
                            }

                            if ($training->promotional_fee_cents !== null) {
                                return $training->feeLabel().' (promotional rate; standard RM '.number_format($training->fee_cents / 100, 2).')';
                            }

                            return $training->feeLabel();
                        }),
                    Myr::input('fee_cents', 'Custom session fee (optional)')
                        ->helperText('Leave blank to charge the standard training programme fee.'),
                ]),

            Section::make('Publication and Status')
                ->description('Control whether this session is hidden as a draft, open for booking, closed, or concluded.')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    Select::make('status')
                        ->label('Session status')
                        ->options(self::statusFormOptions())
                        ->default(SessionStatus::Open->value)
                        ->required()
                        ->live()
                        ->helperText('Open and Scheduled sessions accept bookings until the registration closing deadline or full capacity.'),
                    Toggle::make('evaluation_required')
                        ->label('Require course feedback before certificate issuance')
                        ->helperText('When enabled, participants must complete their feedback form before a certificate is issued.'),
                    Callout::make('Active registrations exist for this session')
                        ->description('Changing the status of an active session keeps all existing registrations, payment records, and certificates intact. Participants are not automatically emailed or refunded.')
                        ->warning()
                        ->columnSpanFull()
                        ->visible(function (?TrainingSession $record, Get $get): bool {
                            if (! $record) {
                                return false;
                            }

                            $selectedStatus = $get('status');
                            $isRestricting = in_array($selectedStatus, [
                                SessionStatus::Draft->value,
                                SessionStatus::Closed->value,
                                SessionStatus::Postponed->value,
                                SessionStatus::Cancelled->value,
                            ], true);

                            return $isRestricting && $record->reservedSeatsCount() > 0;
                        }),
                    Textarea::make('status_note')
                        ->label('Internal staff schedule note')
                        ->maxLength(2000)
                        ->required(fn (Get $get): bool => in_array($get('status'), [SessionStatus::Cancelled->value, SessionStatus::Postponed->value], true))
                        ->columnSpanFull()
                        ->helperText('Visible only to staff. Required when moving dates with existing bookings, postponing or cancelling a session. Does not email participants.'),
                ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Session Overview')
                ->description('Authoritative schedule, location, and pricing details in Malaysia Time (MYT).')
                ->columns(3)
                ->columnSpanFull()
                ->schema([
                    TextEntry::make('training.title')
                        ->label('Training Programme')
                        ->weight('bold')
                        ->columnSpan(2)
                        ->url(fn (TrainingSession $record): ?string => $record->training && (auth()->user()?->can('update', $record->training) ?? false)
                            ? TrainingResource::getUrl('edit', ['record' => $record->training_id])
                            : null),
                    TextEntry::make('operational_status')
                        ->label('Status')
                        ->badge()
                        ->state(fn (TrainingSession $record): string => $record->operationalStatus()['label'])
                        ->color(fn (TrainingSession $record): string => $record->operationalStatus()['color']),
                    TextEntry::make('session_date')
                        ->label('Date')
                        ->state(fn (TrainingSession $record): string => $record->displayDate()),
                    TextEntry::make('session_time')
                        ->label('Time (MYT)')
                        ->state(fn (TrainingSession $record): string => $record->displayTimeRange()),
                    TextEntry::make('session_duration')
                        ->label('Duration')
                        ->state(fn (TrainingSession $record): string => $record->durationLabel()),
                    TextEntry::make('location')
                        ->label('Location')
                        ->state(function (TrainingSession $record): string {
                            if (! $record->venue) {
                                return $record->locationLabel();
                            }

                            return collect([
                                $record->venue->name,
                                $record->venue->city,
                                $record->venue->state,
                            ])->filter()->implode(', ');
                        }),
                    TextEntry::make('instructor.name')
                        ->label('Assigned Trainer')
                        ->placeholder('To be assigned'),
                    TextEntry::make('session_fee')
                        ->label('Fee (MYR)')
                        ->weight('semibold')
                        ->state(fn (TrainingSession $record): string => $record->feeLabel().($record->fee_cents !== null ? ' (Custom rate)' : ' (Standard rate)')),
                    TextEntry::make('registration_deadline')
                        ->label('Registration Closes (MYT)')
                        ->dateTime('d M Y, H:i', timezone: config('training.display_timezone')),
                    TextEntry::make('evaluation_required')
                        ->label('Feedback Requirement')
                        ->state(fn (TrainingSession $record): string => $record->evaluation_required ? 'Required before certificate' : 'Optional'),
                    TextEntry::make('raw_status')
                        ->label('Stored Schedule State')
                        ->state(fn (TrainingSession $record): string => self::statusShortLabel($record->status)),
                    TextEntry::make('status_note')
                        ->label('Internal Staff Schedule Note')
                        ->columnSpanFull()
                        ->visible(fn (TrainingSession $record): bool => filled($record->status_note)),
                ]),

            Section::make('Registration & Seat Summary')
                ->description('Live seat capacity breakdown distinguishing confirmed bookings from temporary seat holds.')
                ->columns(4)
                ->columnSpanFull()
                ->schema([
                    TextEntry::make('available_seats_metric')
                        ->label('Available Seats')
                        ->weight('bold')
                        ->badge()
                        ->color(function (TrainingSession $record): string {
                            $available = $record->availableSeats();
                            if ($available <= 0) {
                                return 'danger';
                            }

                            return $available <= max(2, (int) floor($record->capacity * 0.2)) ? 'warning' : 'success';
                        })
                        ->state(fn (TrainingSession $record): string => $record->seatsSummaryLabel()),
                    TextEntry::make('confirmed_seats_metric')
                        ->label('Confirmed Participants')
                        ->weight('semibold')
                        ->state(fn (TrainingSession $record): string => $record->confirmedSeatsCount().' confirmed'),
                    TextEntry::make('held_seats_metric')
                        ->label('Active Seat Holds')
                        ->state(fn (TrainingSession $record): string => $record->heldSeatsCount().' held (awaiting payment / approval)'),
                    TextEntry::make('bookings_metric')
                        ->label('Authorized Bookings')
                        ->state(function (TrainingSession $record): string {
                            $active = (int) ($record->active_registrations_count ?? $record->registrations()->whereNotIn('status', ['cancelled', 'rejected'])->count());
                            $pending = (int) ($record->pending_registrations_count ?? $record->registrations()->whereIn('status', ['pending', 'awaiting_approval', 'awaiting_payment'])->count());

                            return "{$active} total ({$pending} pending)";
                        }),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['training', 'venue', 'instructor'])->withSeatMetrics())
            ->recordTitleAttribute('starts_at')
            ->searchPlaceholder('Search programme, venue, or ID...')
            ->columns([
                TextColumn::make('starts_at')
                    ->label('Date')
                    ->state(fn (TrainingSession $record): string => $record->displayDate())
                    ->weight('semibold')
                    ->sortable()
                    ->wrap(false)
                    ->extraCellAttributes(['class' => 'fi-schedule-nowrap'])
                    ->visibleFrom('sm')
                    ->description(function (TrainingSession $record): ?HtmlString {
                        $tz = config('training.display_timezone');
                        $parts = [];
                        $parts[] = '<span class="xl:hidden">'.e($record->displayTime()).' · '.e($record->durationLabel()).'</span>';

                        if (in_array($record->status, [SessionStatus::Open, SessionStatus::Scheduled], true) && $record->starts_at->isFuture()) {
                            $parts[] = '<span>Closes '.e($record->registration_deadline->timezone($tz)->format('d M')).'</span>';
                        }

                        return new HtmlString(implode('<br>', $parts));
                    }),

                TextColumn::make('session_time')
                    ->label('Time')
                    ->state(fn (TrainingSession $record): string => $record->displayTime())
                    ->description(fn (TrainingSession $record): string => 'until '.$record->ends_at->timezone(config('training.display_timezone'))->format('H:i'))
                    ->wrap(false)
                    ->extraCellAttributes(['class' => 'fi-schedule-nowrap'])
                    ->visibleFrom('xl'),

                TextColumn::make('training.title')
                    ->label('Training Programme')
                    ->weight('bold')
                    ->wrap()
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        $clean = trim($search);
                        $term = '%'.addcslashes($clean, '\\%_').'%';
                        $numericId = ltrim($clean, '#');

                        return $query->where(function (Builder $q) use ($term, $numericId): void {
                            $q->whereHas('training', fn (Builder $t) => $t->where('title', 'like', $term))
                                ->orWhereHas('venue', fn (Builder $v) => $v->where('name', 'like', $term)->orWhere('city', 'like', $term));

                            if ($numericId !== '' && ctype_digit($numericId)) {
                                $q->orWhere('training_sessions.id', (int) $numericId);
                            }
                        });
                    })
                    ->sortable()
                    ->url(fn (TrainingSession $record): string => $record->training && (auth()->user()?->can('update', $record->training) ?? false)
                        ? TrainingResource::getUrl('edit', ['record' => $record->training_id])
                        : self::getUrl('view', ['record' => $record]))
                    ->description(function (TrainingSession $record): ?HtmlString {
                        $lines = [];

                        $lines[] = '<span class="block sm:hidden font-medium text-gray-700 dark:text-gray-300">'
                            .e($record->displayDate()).' · '.e($record->displayTime()).' · '.e($record->durationLabel())
                            .'</span>';

                        $lines[] = '<span class="block xl:hidden">'
                            .e($record->locationLabel()).' · '.e($record->feeLabel())
                            .'</span>';

                        $lines[] = '<span class="block md:hidden">'
                            .e($record->seatsSummaryLabel())
                            .'</span>';

                        if ($record->instructor) {
                            $lines[] = '<span class="hidden xl:inline">Trainer: '.e($record->instructor->name).'</span>';
                        }

                        return new HtmlString(implode('', $lines));
                    }),

                TextColumn::make('venue.name')
                    ->label('Location')
                    ->state(fn (TrainingSession $record): string => $record->locationLabel())
                    ->description(fn (TrainingSession $record): ?string => $record->venue?->city)
                    ->wrap()
                    ->sortable()
                    ->visibleFrom('xl'),

                TextColumn::make('duration')
                    ->label('Duration')
                    ->state(fn (TrainingSession $record): string => $record->durationLabel())
                    ->wrap(false)
                    ->extraCellAttributes(['class' => 'fi-schedule-nowrap'])
                    ->visibleFrom('xl'),

                TextColumn::make('effective_fee')
                    ->label('Fee')
                    ->state(fn (TrainingSession $record): string => $record->feeLabel())
                    ->description(fn (TrainingSession $record): ?string => $record->fee_cents !== null ? 'Custom rate' : null)
                    ->alignEnd()
                    ->wrap(false)
                    ->extraCellAttributes(['class' => 'fi-schedule-nowrap'])
                    ->weight('medium')
                    ->sortable(query: function (Builder $query, string $direction): Builder {
                        $dir = $direction === 'desc' ? 'DESC' : 'ASC';

                        return $query->orderByRaw(
                            'COALESCE(training_sessions.fee_cents, (SELECT COALESCE(promotional_fee_cents, fee_cents, 0) FROM trainings WHERE trainings.id = training_sessions.training_id), 0) '.$dir
                        );
                    })
                    ->visibleFrom('xl'),

                TextColumn::make('seats')
                    ->label('Seats')
                    ->state(fn (TrainingSession $record): string => $record->seatsSummaryLabel())
                    ->color(function (TrainingSession $record): ?string {
                        $available = $record->availableSeats();
                        if ($available <= 0) {
                            return 'danger';
                        }

                        return $available <= max(2, (int) floor($record->capacity * 0.2)) ? 'warning' : null;
                    })
                    ->weight(fn (TrainingSession $record): string => $record->availableSeats() <= 0 ? 'semibold' : 'medium')
                    ->description(function (TrainingSession $record): ?string {
                        $confirmed = $record->confirmedSeatsCount();
                        $held = $record->heldSeatsCount();

                        if ($confirmed === 0 && $held === 0) {
                            return null;
                        }

                        return collect([
                            $confirmed > 0 ? "{$confirmed} confirmed" : null,
                            $held > 0 ? "{$held} held" : null,
                        ])->filter()->implode(' · ');
                    })
                    ->wrap(false)
                    ->extraCellAttributes(['class' => 'fi-schedule-nowrap'])
                    ->sortable(query: function (Builder $query, string $direction): Builder {
                        [$occupiedSql, $bindings] = TrainingSession::occupiedSeatsSubquerySql();
                        $dir = $direction === 'desc' ? 'DESC' : 'ASC';

                        return $query->orderByRaw("(training_sessions.capacity - {$occupiedSql}) {$dir}", $bindings);
                    })
                    ->visibleFrom('md'),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->extraCellAttributes(['class' => 'fi-schedule-nowrap'])
                    ->state(fn (TrainingSession $record): string => $record->operationalStatus()['label'])
                    ->color(fn (TrainingSession $record): string => $record->operationalStatus()['color']),

                TextColumn::make('registration_deadline')
                    ->label('Registration Closes')
                    ->dateTime('d M Y, H:i', timezone: config('training.display_timezone'))
                    ->sortable()
                    ->wrap(false)
                    ->extraCellAttributes(['class' => 'fi-schedule-nowrap'])
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Filter::make('schedule_period')
                    ->label('Month / Date Range')
                    ->columns(2)
                    ->schema([
                        Select::make('month')
                            ->label('Session month')
                            ->options(fn (): array => self::availableMonthOptions())
                            ->placeholder('Any month')
                            ->columnSpanFull(),
                        DatePicker::make('from_date')
                            ->label('From date (MYT)'),
                        DatePicker::make('until_date')
                            ->label('To date (MYT)'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $tz = config('training.display_timezone');

                        if (filled($data['month'] ?? null)) {
                            $monthStart = CarbonImmutable::createFromFormat('Y-m', (string) $data['month'], $tz);
                            if ($monthStart) {
                                $query->whereBetween('training_sessions.starts_at', [
                                    $monthStart->startOfMonth()->utc(),
                                    $monthStart->endOfMonth()->utc(),
                                ]);
                            }
                        }

                        if (filled($data['from_date'] ?? null)) {
                            $fromUtc = CarbonImmutable::parse((string) $data['from_date'], $tz)->startOfDay()->utc();
                            $query->where('training_sessions.starts_at', '>=', $fromUtc);
                        }

                        if (filled($data['until_date'] ?? null)) {
                            $untilUtc = CarbonImmutable::parse((string) $data['until_date'], $tz)->endOfDay()->utc();
                            $query->where('training_sessions.starts_at', '<=', $untilUtc);
                        }

                        return $query;
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        $tz = config('training.display_timezone');

                        if (filled($data['month'] ?? null)) {
                            $parsed = CarbonImmutable::createFromFormat('Y-m', (string) $data['month'], $tz);
                            $indicators[] = Indicator::make('Month: '.($parsed ? $parsed->format('M Y') : $data['month']))
                                ->removeField('month');
                        }

                        if (filled($data['from_date'] ?? null)) {
                            $indicators[] = Indicator::make('From: '.CarbonImmutable::parse((string) $data['from_date'])->format('d M Y'))
                                ->removeField('from_date');
                        }

                        if (filled($data['until_date'] ?? null)) {
                            $indicators[] = Indicator::make('To: '.CarbonImmutable::parse((string) $data['until_date'])->format('d M Y'))
                                ->removeField('until_date');
                        }

                        return $indicators;
                    }),

                SelectFilter::make('training_id')
                    ->relationship('training', 'title')
                    ->label('Training Programme')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('status')
                    ->label('Session Status')
                    ->options(collect(SessionStatus::cases())->mapWithKeys(fn (SessionStatus $status): array => [
                        $status->value => self::statusShortLabel($status),
                    ])->all()),

                SelectFilter::make('venue_id')
                    ->relationship('venue', 'name')
                    ->label('Location / Venue')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('availability')
                    ->label('Registration Availability')
                    ->options([
                        'open' => 'Open (seats available)',
                        'closing_soon' => 'Closing soon (within 3 days)',
                        'full' => 'Full (0 seats left)',
                        'closed' => 'Registration closed',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return match ($data['value'] ?? null) {
                            'open' => $query->openForRegistration(),
                            'closing_soon' => $query->closingSoon(),
                            'full' => $query->fullSessions(),
                            'closed' => $query->registrationClosed(),
                            default => $query,
                        };
                    }),
            ])
            ->recordActions([
                ViewAction::make()
                    ->label('View')
                    ->tooltip('View session overview and registrations'),
                EditAction::make()
                    ->label('Edit Session')
                    ->iconButton()
                    ->extraAttributes(['class' => 'hidden sm:inline-flex'])
                    ->tooltip('Edit session schedule and settings'),
                ActionGroup::make([
                    Action::make('edit_in_menu')
                        ->label('Edit Session')
                        ->icon(Heroicon::OutlinedPencilSquare)
                        ->authorize('update')
                        ->url(fn (TrainingSession $record): string => self::getUrl('edit', ['record' => $record])),
                    Action::make('registrations')
                        ->label('Review Registrations')
                        ->icon(Heroicon::OutlinedClipboardDocumentList)
                        ->visible(fn (): bool => auth()->user()?->can('registrations.view') ?? false)
                        ->url(fn (TrainingSession $record): string => self::getUrl('view', ['record' => $record]).'#relationManager0'),
                    Action::make('completions')
                        ->label('Training Completions')
                        ->icon(Heroicon::OutlinedCheckCircle)
                        ->visible(fn (): bool => auth()->user()?->can('certificates.view') ?? false)
                        ->url(fn (TrainingSession $record): string => route('filament.admin.pages.completions', ['session' => $record->id])),
                    Action::make('duplicate')
                        ->label('Duplicate as Draft')
                        ->icon(Heroicon::OutlinedDocumentDuplicate)
                        ->authorize('update')
                        ->requiresConfirmation()
                        ->modalHeading('Duplicate Training Session')
                        ->modalDescription('Create a draft copy of this session schedule. Existing registrations are not copied.')
                        ->action(function (TrainingSession $record): void {
                            app(DuplicateTrainingSession::class)->handle($record);
                            Notification::make()->title('Draft session copy created')->success()->send();
                        }),
                    ...collect([
                        SessionStatus::Open,
                        SessionStatus::Closed,
                        SessionStatus::Postponed,
                        SessionStatus::Cancelled,
                    ])->map(fn (SessionStatus $status): Action => Action::make($status->value)
                        ->label(match ($status) {
                            SessionStatus::Open => 'Open Registration',
                            SessionStatus::Closed => 'Close Registration',
                            SessionStatus::Cancelled => 'Cancel Session',
                            default => 'Postpone Session',
                        })
                        ->icon(match ($status) {
                            SessionStatus::Open => Heroicon::OutlinedLockOpen,
                            SessionStatus::Closed => Heroicon::OutlinedLockClosed,
                            SessionStatus::Cancelled => Heroicon::OutlinedXCircle,
                            default => Heroicon::OutlinedClock,
                        })
                        ->authorize('update')
                        ->requiresConfirmation()
                        ->color(match ($status) {
                            SessionStatus::Open => 'success',
                            SessionStatus::Cancelled => 'danger',
                            default => 'warning',
                        })
                        ->visible(fn (TrainingSession $record): bool => $record->status !== $status && $record->status !== SessionStatus::Completed)
                        ->schema(in_array($status, [SessionStatus::Cancelled, SessionStatus::Postponed], true) ? [
                            Textarea::make('status_note')
                                ->label('Reason for change')
                                ->required()
                                ->maxLength(2000),
                        ] : [])
                        ->modalDescription('Update session schedule availability. Existing registrations and payment records are retained for staff review.')
                        ->action(function (TrainingSession $record, array $data) use ($status): void {
                            Gate::authorize('update', $record);
                            app(UpdateTrainingSessionSchedule::class)->handle($record, [
                                'status' => $status,
                                'status_note' => $data['status_note'] ?? $record->status_note,
                            ], auth()->user());
                            Notification::make()->title('Session status updated to '.self::statusShortLabel($status))->success()->send();
                        })),
                ])
                    ->label('More')
                    ->tooltip('More session actions'),
            ])
            ->emptyStateHeading('No training sessions match this view')
            ->emptyStateDescription('Create a new training session or clear your search and filters to see other scheduled dates.')
            ->defaultSort(fn (Builder $query): Builder => $query->orderedBySchedule())
            ->defaultSortOptionLabel('Upcoming sessions first');
    }

    public static function getRelations(): array
    {
        return [
            RegistrationsRelationManager::class,
            WaitlistRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTrainingSessions::route('/'),
            'create' => CreateTrainingSession::route('/create'),
            'view' => ViewTrainingSession::route('/{record}'),
            'edit' => EditTrainingSession::route('/{record}/edit'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function statusFormOptions(): array
    {
        return [
            SessionStatus::Draft->value => 'Draft — Hidden from public',
            SessionStatus::Scheduled->value => 'Scheduled — Upcoming, open for booking',
            SessionStatus::Open->value => 'Open for Registration',
            SessionStatus::Closed->value => 'Registration Closed',
            SessionStatus::Completed->value => 'Completed',
            SessionStatus::Postponed->value => 'Postponed',
            SessionStatus::Cancelled->value => 'Cancelled',
        ];
    }

    public static function statusShortLabel(SessionStatus $status): string
    {
        return match ($status) {
            SessionStatus::Draft => 'Draft',
            SessionStatus::Scheduled => 'Upcoming',
            SessionStatus::Open => 'Open for Registration',
            SessionStatus::Closed => 'Registration Closed',
            SessionStatus::Completed => 'Completed',
            SessionStatus::Postponed => 'Postponed',
            SessionStatus::Cancelled => 'Cancelled',
        };
    }

    /**
     * Build distinct Year-Month filter options efficiently without hydrating full models.
     *
     * @return array<string, string>
     */
    private static function availableMonthOptions(): array
    {
        $tz = config('training.display_timezone');

        $yearMonths = TrainingSession::query()
            ->selectRaw('SUBSTR(starts_at, 1, 7) as ym')
            ->distinct()
            ->orderBy('ym', 'desc')
            ->pluck('ym');

        $options = [];
        foreach ($yearMonths as $ym) {
            if (! is_string($ym) || strlen($ym) !== 7) {
                continue;
            }

            $parsed = CarbonImmutable::createFromFormat('Y-m', $ym, $tz);
            if ($parsed) {
                $options[$ym] = $parsed->format('F Y');
            }
        }

        return $options;
    }
}
