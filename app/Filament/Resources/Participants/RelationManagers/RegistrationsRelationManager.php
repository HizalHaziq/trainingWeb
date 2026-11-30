<?php

namespace App\Filament\Resources\Participants\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RegistrationsRelationManager extends RelationManager
{
    protected static string $relationship = 'registrationParticipants';

    protected static ?string $title = 'Training enrollment history';

    public function form(Schema $schema): Schema
    {
        return $schema;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('registration.reference')
            ->columns([
                TextColumn::make('registration.reference')->label('Reference')->searchable(),
                TextColumn::make('registration.session.training.title')->label('Programme')->wrap(),
                TextColumn::make('registration.session.starts_at')->label('Schedule (MYT)')->dateTime('d M Y, H:i', timezone: config('training.display_timezone')),
                TextColumn::make('registration.sponsorship')->label('Sponsorship')->badge(),
                TextColumn::make('registration.status')
                    ->label('Registration status')
                    ->badge()
                    ->formatStateUsing(fn ($state) => ucfirst(str_replace('_', ' ', $state instanceof \BackedEnum ? $state->value : (string) $state)))
                    ->color(fn ($state) => match ($state instanceof \BackedEnum ? $state->value : (string) $state) {
                        'confirmed', 'completed' => 'success',
                        'pending', 'awaiting_payment', 'awaiting_approval' => 'warning',
                        'cancelled', 'rejected' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('created_at')->label('Enrolled at')->dateTime('d M Y'),
            ]);
    }
}
