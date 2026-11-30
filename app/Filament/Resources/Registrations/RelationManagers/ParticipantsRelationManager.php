<?php

namespace App\Filament\Resources\Registrations\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ParticipantsRelationManager extends RelationManager
{
    protected static string $relationship = 'registrationParticipants';

    protected static ?string $title = 'Registered participants';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('participant.full_name')->label('Full name')->searchable(),
                TextColumn::make('participant.email')->label('Email')->searchable(),
                TextColumn::make('participant.phone')->label('Phone')->placeholder('—'),
                TextColumn::make('participant.job_title')->label('Job title')->placeholder('—'),
                TextColumn::make('fee_cents')->label('Fee')->formatStateUsing(fn (int $state): string => 'RM '.number_format($state / 100, 2)),
            ])
            ->emptyStateHeading('No participants')
            ->emptyStateDescription('No participant records are associated with this registration.');
    }
}
