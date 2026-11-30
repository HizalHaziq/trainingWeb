<?php

namespace App\Filament\Resources\Trainings\RelationManagers;

use App\Actions\DuplicateTrainingSession;
use App\Actions\UpdateTrainingSessionSchedule;
use App\Enums\SessionStatus;
use App\Filament\Resources\TrainingSessions\TrainingSessionResource;
use App\Models\TrainingSession;
use App\Models\Venue;
use App\Support\Myr;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

class SessionsRelationManager extends RelationManager
{
    protected static string $relationship = 'sessions';

    protected static ?string $title = 'Training Sessions';

    protected static bool $isLazy = false;

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return ! $ownerRecord->trashed()
            && (auth()->user()?->can('update', $ownerRecord) ?? false)
            && (auth()->user()?->can('sessions.view') ?? false);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            DateTimePicker::make('starts_at')
                ->label('Start date & time (MYT)')
                ->timezone(config('training.display_timezone'))
                ->seconds(false)
                ->required()
                ->helperText('First day start date and time in Malaysia Time.'),
            DateTimePicker::make('ends_at')
                ->label('End date & time (MYT)')
                ->timezone(config('training.display_timezone'))
                ->seconds(false)
                ->after('starts_at')
                ->required()
                ->helperText('Must be after start date and time.'),
            DateTimePicker::make('registration_deadline')
                ->label('Registration closing date & time (MYT)')
                ->timezone(config('training.display_timezone'))
                ->seconds(false)
                ->beforeOrEqual('starts_at')
                ->required()
                ->helperText('Registrations close according to this deadline.'),
            TextInput::make('capacity')
                ->label('Maximum seats')
                ->integer()
                ->minValue(1)
                ->maxValue(100000)
                ->required()
                ->helperText('Maximum participants who may register for this session.')
                ->rule(fn (?TrainingSession $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                    if ($record && (int) $value < (int) TrainingSession::withReservedSeats()->findOrFail($record->id)->reserved_seats) {
                        $fail('Seat capacity cannot be lower than existing reservations.');
                    }
                })
                ->default(fn (self $livewire): int => $livewire->getOwnerRecord()->default_capacity),
            Select::make('venue_id')
                ->label('Training venue')
                ->relationship('venue', 'name', modifyQueryUsing: fn ($query, ?TrainingSession $record) => $query->where(fn ($query) => $query->where('is_active', true)->when($record?->venue_id, fn ($query, $id) => $query->orWhereKey($id))))
                ->searchable()
                ->preload()
                ->placeholder('Online or venue to be announced')
                ->createOptionForm([
                    TextInput::make('name')->required()->maxLength(255),
                    TextInput::make('city')->required()->maxLength(255),
                    TextInput::make('state')->maxLength(255),
                    Textarea::make('address')->maxLength(2000),
                    TextInput::make('capacity')->integer()->minValue(1)->maxValue(100000),
                ])->createOptionUsing(function (array $data): int {
                    Gate::authorize('create', Venue::class);

                    return Venue::create($data)->id;
                })->createOptionAction(fn ($action) => $action->visible(fn (): bool => auth()->user()->can('create', Venue::class))),
            Select::make('instructor_id')
                ->label('Assigned trainer (optional)')
                ->relationship('instructor', 'name', modifyQueryUsing: fn ($query, ?TrainingSession $record) => $query->where(fn ($query) => $query->where('is_active', true)->when($record?->instructor_id, fn ($query, $id) => $query->orWhereKey($id))))
                ->searchable()
                ->preload()
                ->placeholder('To be assigned'),
            Myr::input('fee_cents', 'Custom session fee (optional)')
                ->helperText('Leave blank to charge the standard programme fee.'),
            Select::make('status')
                ->label('Session status')
                ->options(TrainingSessionResource::statusFormOptions())
                ->default('draft')
                ->required(),
            Textarea::make('status_note')
                ->label('Internal staff schedule note')
                ->maxLength(2000)
                ->columnSpanFull()
                ->helperText('Staff only. Changing status does not email participants or change existing registrations.'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['training', 'venue', 'instructor'])->withSeatMetrics())
            ->recordTitleAttribute('starts_at')
            ->columns([
                TextColumn::make('starts_at')
                    ->label('Date')
                    ->state(fn (TrainingSession $record): string => $record->displayDate())
                    ->weight('semibold')
                    ->sortable()
                    ->wrap(false),
                TextColumn::make('session_time')
                    ->label('Time')
                    ->state(fn (TrainingSession $record): string => $record->displayTime())
                    ->wrap(false)
                    ->visibleFrom('lg'),
                TextColumn::make('venue.name')
                    ->label('Location')
                    ->state(fn (TrainingSession $record): string => $record->locationLabel())
                    ->description(fn (TrainingSession $record): ?string => $record->instructor ? 'Trainer: '.$record->instructor->name : null)
                    ->wrap()
                    ->searchable(),
                TextColumn::make('duration')
                    ->label('Duration')
                    ->state(fn (TrainingSession $record): string => $record->durationLabel())
                    ->wrap(false)
                    ->visibleFrom('lg'),
                TextColumn::make('fee')
                    ->label('Fee')
                    ->state(fn (TrainingSession $record): string => $record->feeLabel())
                    ->alignEnd()
                    ->wrap(false)
                    ->visibleFrom('md'),
                TextColumn::make('seats')
                    ->label('Seats')
                    ->state(fn (TrainingSession $record): string => $record->seatsSummaryLabel())
                    ->description(fn (TrainingSession $record): ?string => $record->confirmedSeatsCount() > 0 ? $record->confirmedSeatsCount().' confirmed' : null)
                    ->wrap(false),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->state(fn (TrainingSession $record): string => $record->operationalStatus()['label'])
                    ->color(fn (TrainingSession $record): string => $record->operationalStatus()['color']),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(collect(SessionStatus::cases())->mapWithKeys(fn (SessionStatus $status): array => [
                        $status->value => TrainingSessionResource::statusShortLabel($status),
                    ])->all()),
            ])
            ->headerActions([
                CreateAction::make()->label('Create Training Session'),
            ])
            ->recordActions([
                Action::make('view')
                    ->label('View')
                    ->icon(Heroicon::OutlinedEye)
                    ->url(fn (TrainingSession $record): string => TrainingSessionResource::getUrl('view', ['record' => $record])),
                EditAction::make()
                    ->using(fn (TrainingSession $record, array $data): TrainingSession => app(UpdateTrainingSessionSchedule::class)->handle($record, $data, auth()->user()))
                    ->label('Edit')
                    ->mutateRecordDataUsing(fn (array $data, TrainingSession $record): array => array_replace($data, ['status_note' => $record->status_note])),
                ActionGroup::make([
                    Action::make('completions')
                        ->label('Training Completions')
                        ->icon(Heroicon::OutlinedCheckCircle)
                        ->visible(fn (): bool => auth()->user()?->can('certificates.view') ?? false)
                        ->url(fn (TrainingSession $record): string => route('filament.admin.pages.completions', ['session' => $record->id])),
                    Action::make('duplicate')
                        ->label('Duplicate as draft')
                        ->icon(Heroicon::OutlinedDocumentDuplicate)
                        ->authorize('update')
                        ->requiresConfirmation()
                        ->modalDescription('Copy the schedule into a draft. Review dates before opening it. No registrations are copied.')
                        ->action(function (TrainingSession $record): void {
                            app(DuplicateTrainingSession::class)->handle($record);
                            Notification::make()->title('Draft session created')->success()->send();
                        }),
                    ...collect([SessionStatus::Open, SessionStatus::Closed, SessionStatus::Cancelled, SessionStatus::Postponed])->map(fn (SessionStatus $status): Action => Action::make($status->value)->label(match ($status) {
                        SessionStatus::Open => 'Open', SessionStatus::Closed => 'Close', SessionStatus::Cancelled => 'Cancel', default => 'Postpone'
                    })
                        ->authorize('update')->requiresConfirmation()->color($status === SessionStatus::Open ? 'success' : 'warning')
                        ->visible(fn (TrainingSession $record): bool => $record->status !== $status && $record->status !== SessionStatus::Completed)
                        ->schema(in_array($status, [SessionStatus::Cancelled, SessionStatus::Postponed]) ? [Textarea::make('status_note')->label('Private reason')->required()->maxLength(2000)] : [])
                        ->modalDescription('Update schedule visibility. Existing registrations are retained; no emails or refunds are sent.')
                        ->action(function (TrainingSession $record, array $data) use ($status): void {
                            Gate::authorize('update', $record->training);
                            app(UpdateTrainingSessionSchedule::class)->handle($record, ['status' => $status, 'status_note' => $data['status_note'] ?? null], auth()->user());
                            Notification::make()->title('Session status updated')->success()->send();
                        })),
                ])->label('More'),
            ])
            ->defaultSort('starts_at', 'asc');
    }
}
