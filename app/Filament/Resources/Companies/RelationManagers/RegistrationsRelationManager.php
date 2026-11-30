<?php

namespace App\Filament\Resources\Companies\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RegistrationsRelationManager extends RelationManager
{
    protected static string $relationship = 'registrations';

    protected static ?string $title = 'Sponsored registrations';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('reference')->label('Reference')->searchable()->copyable(),
                TextColumn::make('session.training.title')->label('Training programme')->wrap(),
                TextColumn::make('session.starts_at')->label('Session date')->dateTime('d M Y, H:i'),
                TextColumn::make('seat_count')->label('Seats'),
                TextColumn::make('total_cents')->label('Total')->formatStateUsing(fn (int $state): string => 'RM '.number_format($state / 100, 2)),
                TextColumn::make('status')->badge()->formatStateUsing(fn ($state) => ucfirst(str_replace('_', ' ', $state instanceof \BackedEnum ? $state->value : (string) $state))),
                TextColumn::make('submitted_at')->label('Submitted')->dateTime('d M Y'),
            ])
            ->emptyStateHeading('No registrations')
            ->emptyStateDescription('No training registrations are linked to this company.');
    }
}
