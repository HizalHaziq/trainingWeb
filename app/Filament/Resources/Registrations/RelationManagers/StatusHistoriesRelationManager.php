<?php

namespace App\Filament\Resources\Registrations\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class StatusHistoriesRelationManager extends RelationManager
{
    protected static string $relationship = 'statusHistories';

    protected static ?string $title = 'Status transition audit trail';

    public function form(Schema $schema): Schema
    {
        return $schema;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('to_status')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Timestamp (MYT)')
                    ->dateTime('d M Y, H:i:s', timezone: config('training.display_timezone'))
                    ->sortable(),

                TextColumn::make('from_status')
                    ->label('Previous status')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state ? ucfirst(str_replace('_', ' ', (string) $state)) : 'Initial')
                    ->color('gray'),

                TextColumn::make('to_status')
                    ->label('New status')
                    ->badge()
                    ->formatStateUsing(fn ($state) => ucfirst(str_replace('_', ' ', (string) $state)))
                    ->color(fn (string $state) => match ($state) {
                        'confirmed', 'completed' => 'success',
                        'pending', 'awaiting_payment', 'awaiting_approval' => 'warning',
                        'cancelled', 'rejected' => 'danger',
                        default => 'info',
                    }),

                TextColumn::make('changedBy.name')
                    ->label('Changed by')
                    ->placeholder('System / Applicant'),

                TextColumn::make('reason')
                    ->label('Reason / Notes')
                    ->wrap()
                    ->placeholder('—'),
            ])
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('No status transitions recorded yet');
    }
}
