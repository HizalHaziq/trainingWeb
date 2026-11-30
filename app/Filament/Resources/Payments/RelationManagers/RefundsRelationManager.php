<?php

namespace App\Filament\Resources\Payments\RelationManagers;

use App\Enums\RefundStatus;
use App\Exceptions\PaymentException;
use App\Models\Refund;
use App\Services\Payment\RefundService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;

class RefundsRelationManager extends RelationManager
{
    protected static string $relationship = 'refunds';

    protected static ?string $title = 'Disbursements & refund history';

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
                    ->label('Refund ref')
                    ->searchable()
                    ->copyable(),

                TextColumn::make('amount_cents')
                    ->label('Refund amount')
                    ->formatStateUsing(fn (int $state): string => 'RM '.number_format($state / 100, 2)),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn ($state) => match ($state instanceof BackedEnum ? $state->value : $state) {
                        'succeeded' => 'success',
                        'approved' => 'warning',
                        'rejected', 'failed' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn ($state) => ucfirst($state instanceof BackedEnum ? $state->value : (string) $state)),

                TextColumn::make('provider_refund_id')->label('Provider refund ID')->placeholder('—'),
                TextColumn::make('provider_status')->label('Verified provider status')->placeholder('—'),

                TextColumn::make('payee_name')
                    ->label('Beneficiary / Payee')
                    ->placeholder('—'),

                TextColumn::make('bank_code')
                    ->label('Bank')
                    ->placeholder('—'),

                TextColumn::make('bank_account_number')
                    ->label('Account no.')
                    ->placeholder('—'),

                TextColumn::make('authorizedBy.name')
                    ->label('Authorized by')
                    ->placeholder('—'),

                TextColumn::make('disbursed_at')
                    ->label('Disbursed at')
                    ->dateTime('d M Y, H:i', timezone: config('training.display_timezone'))
                    ->placeholder('Pending disbursement'),

                TextColumn::make('disbursedBy.name')
                    ->label('Disbursed by')
                    ->placeholder('—'),
            ])
            ->recordActions([
                Action::make('stripe_refund')
                    ->label('Submit Stripe test refund')
                    ->authorize(fn (): bool => auth()->user()->can('refunds.manage'))
                    ->visible(fn (Refund $record): bool => $record->payment->provider === 'stripe' && $record->status === RefundStatus::Approved && ! $record->provider_refund_id)
                    ->requiresConfirmation()
                    ->modalDescription('Submit this approved refund to Stripe in test mode. Pending provider responses remain pending disbursement.')
                    ->action(function (Refund $record): void {
                        try {
                            $refund = RefundService::executeStripeRefund($record, auth()->user());
                            Notification::make()->title($refund->status === RefundStatus::Succeeded ? 'Stripe test refund verified' : 'Stripe test refund submitted; provider verification pending')->success()->send();
                        } catch (PaymentException $exception) {
                            Notification::make()->title('Stripe refund could not be verified')->body($exception->getMessage())->danger()->send();
                        }
                    }),
                Action::make('verify_stripe_refund')
                    ->label('Verify Stripe refund')
                    ->authorize(fn (): bool => auth()->user()->can('refunds.manage'))
                    ->visible(fn (Refund $record): bool => $record->payment->provider === 'stripe' && filled($record->provider_refund_id))
                    ->action(function (Refund $record): void {
                        Gate::authorize('refunds.manage');
                        try {
                            RefundService::reconcileStripeRefund($record);
                            Notification::make()->title('Stripe refund state verified')->success()->send();
                        } catch (PaymentException $exception) {
                            Notification::make()->title('Stripe refund verification unavailable')->body($exception->getMessage())->warning()->send();
                        }
                    }),

                Action::make('mark_disbursed')
                    ->authorize(fn (): bool => auth()->user()->can('refunds.manage'))
                    ->label('Record Disbursement')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->visible(fn (Refund $record): bool => $record->payment->provider !== 'stripe' && $record->status === RefundStatus::Approved)
                    ->requiresConfirmation()
                    ->modalHeading('Record Manual / Gateway Disbursement')
                    ->modalDescription('Record that the bank transfer or Payment Order for this refund has been executed.')
                    ->schema([
                        TextInput::make('provider_refund_id')
                            ->label('Bank transaction ref / Billplz Order ID')
                            ->maxLength(255)
                            ->helperText('Optional reference number from the bank transfer or Billplz disbursement.'),
                        Textarea::make('staff_notes')
                            ->label('Disbursement notes')
                            ->maxLength(1000),
                    ])
                    ->action(function (Refund $record, array $data): void {
                        try {
                            Gate::authorize('refunds.manage');
                            RefundService::markDisbursed(
                                $record,
                                auth()->user(),
                                $data['provider_refund_id'] ?? null,
                                $data['staff_notes'] ?? null
                            );
                            Notification::make()->title('Refund marked as disbursed')->success()->send();
                        } catch (PaymentException $e) {
                            Notification::make()->title('Cannot record disbursement')->body($e->getMessage())->danger()->send();
                        }
                    }),
            ])
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('No refunds issued')
            ->emptyStateDescription('Disbursements and refund requests will be tracked here.');
    }
}
