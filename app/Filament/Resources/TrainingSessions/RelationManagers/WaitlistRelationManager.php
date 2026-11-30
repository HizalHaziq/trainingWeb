<?php

namespace App\Filament\Resources\TrainingSessions\RelationManagers;

use App\Exceptions\BookingException;
use App\Models\TrainingWaitlistEntry;
use App\Services\TrainingWaitlistService;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class WaitlistRelationManager extends RelationManager
{
    protected static string $relationship = 'waitlistEntries';

    protected static ?string $title = 'Waitlist';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return (auth()->user()?->can('sessions.manage') ?? false) && TrainingWaitlistEntry::isAvailable();
    }

    public function table(Table $table): Table
    {
        return $table->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['company', 'user']))
            ->defaultSort('created_at')
            ->columns([
                TextColumn::make('customer')->state(fn (TrainingWaitlistEntry $entry): ?string => $entry->company?->name ?? $entry->user?->name),
                TextColumn::make('quantity')->label('Requested seats'),
                TextColumn::make('created_at')->label('Joined')->dateTime(timezone: config('training.display_timezone')),
                TextColumn::make('offer_expires_at')->label('Invitation expires')->dateTime(timezone: config('training.display_timezone')),
            ])
            ->recordActions([
                Action::make('invite')->label('Send invitation')
                    ->authorize(fn (): bool => auth()->user()?->can('sessions.manage') ?? false)
                    ->schema([
                        TextInput::make('hours')->label('Valid for (hours)')->required()->integer()->minValue(1)->maxValue(168),
                    ])->action(function (TrainingWaitlistEntry $record, array $data): void {
                        try {
                            TrainingWaitlistService::offer($record, auth()->user(), (int) $data['hours']);
                            Notification::make()->title('Invitation issued')->success()->send();
                        } catch (BookingException $exception) {
                            Notification::make()->title($exception->getMessage())->danger()->send();
                        }
                    }),
            ]);
    }
}
