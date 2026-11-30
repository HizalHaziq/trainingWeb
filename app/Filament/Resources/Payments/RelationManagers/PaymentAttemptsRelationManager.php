<?php

namespace App\Filament\Resources\Payments\RelationManagers;

use BackedEnum;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PaymentAttemptsRelationManager extends RelationManager
{
    protected static string $relationship = 'attempts';

    protected static ?string $title = 'Payment attempts & gateway transactions';

    public function form(Schema $schema): Schema
    {
        return $schema;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('reference')
            ->columns([
                TextColumn::make('reference')
                    ->label('Attempt ref')
                    ->searchable()
                    ->copyable(),

                TextColumn::make('checkout_session_id')->label('Stripe Checkout Session')->copyable()->placeholder('—'),
                TextColumn::make('payment_intent_id')->label('Stripe PaymentIntent')->copyable()->placeholder('—'),
                TextColumn::make('provider_expires_at')->label('Provider expiry (MYT)')->dateTime(timezone: config('training.display_timezone'))->placeholder('—'),

                TextColumn::make('bill_id')
                    ->label('Gateway bill ID')
                    ->placeholder('—')
                    ->searchable()
                    ->copyable(),

                TextColumn::make('amount_cents')
                    ->label('Amount')
                    ->formatStateUsing(fn (int $state): string => 'RM '.number_format($state / 100, 2)),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn ($state) => match ($state instanceof BackedEnum ? $state->value : $state) {
                        'completed' => 'success',
                        'pending' => 'warning',
                        'failed' => 'danger',
                        'expired' => 'gray',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn ($state) => ucfirst($state instanceof BackedEnum ? $state->value : (string) $state)),

                TextColumn::make('ip_address')
                    ->label('Client IP')
                    ->placeholder('—'),

                TextColumn::make('error_message')
                    ->label('Gateway / Error message')
                    ->wrap()
                    ->placeholder('—'),

                TextColumn::make('created_at')
                    ->label('Initiated at')
                    ->dateTime('d M Y, H:i:s', timezone: config('training.display_timezone'))
                    ->sortable(),

                TextColumn::make('completed_at')
                    ->label('Completed at')
                    ->dateTime('d M Y, H:i:s', timezone: config('training.display_timezone'))
                    ->placeholder('—'),
            ])
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('No attempts recorded')
            ->emptyStateDescription('Gateway transaction attempts will appear here.');
    }
}
