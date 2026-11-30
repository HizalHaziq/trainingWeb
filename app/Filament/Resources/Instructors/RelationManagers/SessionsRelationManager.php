<?php

namespace App\Filament\Resources\Instructors\RelationManagers;

use App\Filament\Resources\Trainings\TrainingResource;
use App\Models\TrainingSession;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class SessionsRelationManager extends RelationManager
{
    protected static string $relationship = 'sessions';

    protected static bool $isLazy = false;

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return auth()->user()?->can('update', $ownerRecord) && auth()->user()?->can('sessions.view');
    }

    public function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('training.title')->label('Programme')->searchable()->wrap(),
            TextColumn::make('starts_at')->label('Starts (MYT)')->dateTime('d M Y, H:i', timezone: config('training.display_timezone'))->sortable(),
            TextColumn::make('ends_at')->label('Ends (MYT)')->dateTime('d M Y, H:i', timezone: config('training.display_timezone')),
            TextColumn::make('venue.name')->placeholder('To be assigned'),
            TextColumn::make('status')->badge(),
        ])->recordActions([
            Action::make('programme')->label('Manage programme')->visible(fn (TrainingSession $record): bool => $record->training && auth()->user()->can('update', $record->training))
                ->url(fn (TrainingSession $record): string => TrainingResource::getUrl('edit', ['record' => $record->training_id])),
        ])->emptyStateHeading('No assigned schedules')->defaultSort('starts_at', 'desc');
    }
}
