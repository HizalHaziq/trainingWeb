<?php

namespace App\Filament\Resources\Registrations\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'payments';

    protected static ?string $title = 'Payment records';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('reference')->label('Payment ref')->searchable()->copyable(),
                TextColumn::make('amount_cents')->label('Amount')->formatStateUsing(fn (int $state): string => 'RM '.number_format($state / 100, 2)),
                TextColumn::make('provider')->label('Provider')->badge(),
                TextColumn::make('status')->badge()->color(fn ($state) => match ($state instanceof \BackedEnum ? $state->value : $state) {
                    'succeeded' => 'success',
                    'pending' => 'warning',
                    'cancelled', 'failed', 'refunded' => 'danger',
                    default => 'gray',
                }),
                TextColumn::make('paid_at')->label('Paid at')->dateTime('d M Y, H:i'),
                TextColumn::make('created_at')->label('Initiated')->dateTime('d M Y, H:i'),
            ])
            ->emptyStateHeading('No payments')
            ->emptyStateDescription('No payment records have been created for this registration.');
    }
}
