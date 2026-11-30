<?php

namespace App\Filament\Resources\Payments;

use App\Enums\PaymentStatus;
use App\Enums\ReconciliationStatus;
use App\Enums\RefundStatus;
use App\Exceptions\PaymentException;
use App\Filament\Resources\Payments\Pages\ListPayments;
use App\Filament\Resources\Payments\Pages\ViewPayment;
use App\Filament\Resources\Payments\RelationManagers\PaymentAttemptsRelationManager;
use App\Filament\Resources\Payments\RelationManagers\RefundsRelationManager;
use App\Models\AuditLog;
use App\Models\Payment;
use App\Services\Payment\PaymentReconciliationService;
use App\Services\Payment\ReceiptService;
use App\Services\Payment\RefundService;
use App\Support\SafeCsv;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

class PaymentResource extends Resource
{
    protected static ?string $model = Payment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = 'Results & Finance';

    protected static ?string $navigationLabel = 'Payments';

    protected static ?string $pluralModelLabel = 'Payment records';

    protected static ?string $recordTitleAttribute = 'reference';

    protected static ?int $navigationSort = 4;

    public static function getNavigationBadge(): ?string
    {
        if (! (auth()->user()?->can('payments.view') ?? false)) {
            return null;
        }

        $issues = Payment::needsFinanceReview()->count();

        return $issues > 0 ? (string) $issues : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Payment transaction summary')->columns(2)->columnSpanFull()->schema([
                TextInput::make('reference')
                    ->label('Payment reference')
                    ->disabled(),

                TextInput::make('status')
                    ->label('Status')
                    ->formatStateUsing(fn ($state) => ucfirst($state instanceof BackedEnum ? $state->value : (string) $state))
                    ->disabled(),

                TextInput::make('amount_display')
                    ->label('Amount')
                    ->formatStateUsing(fn (?Payment $record) => $record?->formattedAmount())
                    ->disabled(),

                TextInput::make('paid_amount_display')
                    ->label('Paid amount')
                    ->formatStateUsing(fn (?Payment $record) => $record?->formattedPaidAmount())
                    ->disabled(),

                TextInput::make('provider')
                    ->label('Gateway provider')
                    ->formatStateUsing(fn ($state) => strtoupper((string) $state))
                    ->disabled(),

                TextInput::make('environment')
                    ->label('Environment')
                    ->formatStateUsing(fn ($state) => ucfirst((string) $state))
                    ->disabled(),

                TextInput::make('payment_method')
                    ->label('Method')
                    ->formatStateUsing(fn ($state) => strtoupper((string) ($state ?: 'N/A')))
                    ->disabled(),

                TextInput::make('paid_at')
                    ->label('Paid at (MYT)')
                    ->formatStateUsing(fn (?Payment $record) => $record?->paid_at?->timezone(config('training.display_timezone'))->format('d M Y, H:i:s') ?? '—')
                    ->disabled(),

                TextInput::make('created_at')
                    ->label('Initiated at (MYT)')
                    ->formatStateUsing(fn (?Payment $record) => $record?->created_at?->timezone(config('training.display_timezone'))->format('d M Y, H:i:s'))
                    ->disabled(),
            ]),

            Section::make('Applicant & registration')->columns(2)->columnSpanFull()->schema([
                TextInput::make('registration_reference')
                    ->label('Registration reference')
                    ->formatStateUsing(fn (?Payment $record) => $record?->registration?->reference)
                    ->disabled(),

                TextInput::make('customer_name')
                    ->label('Customer / Company name')
                    ->formatStateUsing(fn (?Payment $record) => $record?->customerName())
                    ->disabled(),

                TextInput::make('customer_email')
                    ->label('Customer contact email')
                    ->formatStateUsing(fn (?Payment $record) => $record?->customerEmail())
                    ->disabled(),

                TextInput::make('training_programme')
                    ->label('Training programme')
                    ->formatStateUsing(fn (?Payment $record) => $record?->registration?->session?->training?->title ?? '—')
                    ->disabled(),
            ]),

            Section::make('External transfer evidence under review')
                ->visible(fn (?Payment $record): bool => auth()->user()->can('payments.reconcile') && filled($record?->metadata['transfer_evidence'] ?? null))
                ->schema([
                    TextInput::make('observed_transfer_reference')->label('Bank reference')->disabled()
                        ->formatStateUsing(fn (Payment $record) => $record->metadata['transfer_evidence']['reference'] ?? null),
                    TextInput::make('observed_transfer_amount')->label('Amount observed (MYR)')->disabled()
                        ->formatStateUsing(fn (Payment $record) => $record->metadata['transfer_evidence']['observed_myr'] ?? null),
                    TextInput::make('observed_transfer_date')->label('Statement date')->disabled()
                        ->formatStateUsing(fn (Payment $record) => $record->metadata['transfer_evidence']['statement_date'] ?? null),
                ]),
            Section::make('Gateway & bill details')->columns(2)->columnSpanFull()->schema([
                TextInput::make('checkout_session_id')->label('Stripe Checkout Session')->disabled(),
                TextInput::make('payment_intent_id')->label('Stripe PaymentIntent')->disabled(),
                TextInput::make('provider_created_at')->label('Provider created at (MYT)')->formatStateUsing(fn (?Payment $record): string => $record?->provider_created_at?->timezone(config('training.display_timezone'))->format('d M Y, H:i:s') ?? '—')->disabled(),
                TextInput::make('provider_updated_at')->label('Provider verified at (MYT)')->formatStateUsing(fn (?Payment $record): string => $record?->provider_updated_at?->timezone(config('training.display_timezone'))->format('d M Y, H:i:s') ?? '—')->disabled(),
                TextInput::make('resolution_reason')->label('Manual review reason')->formatStateUsing(fn (?Payment $record): ?string => $record?->registration?->resolution_reason)->disabled(),

                TextInput::make('provider_bill_id')
                    ->label('Gateway bill ID')
                    ->disabled(),

                TextInput::make('provider_transaction_id')
                    ->label('Gateway transaction ID')
                    ->disabled(),

                TextInput::make('bill_url')
                    ->label('Hosted bill URL')
                    ->disabled(),

                TextInput::make('idempotency_key')
                    ->label('Idempotency key')
                    ->disabled(),

                Textarea::make('failure_reason')
                    ->label('Failure reason')
                    ->disabled()
                    ->columnSpanFull()
                    ->visible(fn (?Payment $record) => ! empty($record?->failure_reason)),
            ]),

            Section::make('Reconciliation & receipt')->columns(2)->columnSpanFull()->schema([
                TextInput::make('reconciliation_status')
                    ->label('Reconciliation status')
                    ->formatStateUsing(fn ($state) => ucfirst($state instanceof BackedEnum ? $state->value : (string) $state))
                    ->disabled(),

                TextInput::make('reconciled_at')
                    ->label('Reconciled at')
                    ->formatStateUsing(fn (?Payment $record) => $record?->reconciled_at?->timezone(config('training.display_timezone'))->format('d M Y, H:i') ?? '—')
                    ->disabled(),

                TextInput::make('receipt_number')
                    ->label('Receipt number')
                    ->formatStateUsing(fn (?Payment $record) => $record?->receipt?->number ?? '—')
                    ->disabled(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('reference')
            ->columns([
                TextColumn::make('reference')
                    ->label('Payment reference')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->weight('bold')
                    ->description(fn (Payment $record): string => 'Booking: '.($record->registration?->reference ?? '—')),

                TextColumn::make('registration.reference')
                    ->label('Registration')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('customer_name')
                    ->label('Participant / Company')
                    ->getStateUsing(fn (Payment $record): string => $record->customerName())
                    ->wrap(),

                TextColumn::make('amount_cents')
                    ->label('Amount (MYR)')
                    ->formatStateUsing(fn (int $state): string => 'RM '.number_format($state / 100, 2))
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Payment status')
                    ->badge()
                    ->color(fn ($state) => match ($state instanceof BackedEnum ? $state->value : $state) {
                        'succeeded' => 'success',
                        'pending' => 'warning',
                        'failed' => 'danger',
                        'refunded' => 'info',
                        'cancelled' => 'gray',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn ($state) => ucfirst($state instanceof BackedEnum ? $state->value : (string) $state)),

                TextColumn::make('reconciliation_status')
                    ->label('Reconciliation')
                    ->badge()
                    ->color(fn ($state) => match ($state instanceof BackedEnum ? $state->value : $state) {
                        'matched' => 'success',
                        'flagged', 'requires_resolution' => 'warning',
                        'mismatched' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn ($state) => ucfirst(str_replace('_', ' ', $state instanceof BackedEnum ? $state->value : (string) $state))),

                TextColumn::make('paid_at')
                    ->label('Paid at (MYT)')
                    ->dateTime('d M Y, H:i', timezone: config('training.display_timezone'))
                    ->placeholder('—')
                    ->sortable(),

                TextColumn::make('provider')
                    ->label('Gateway')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => strtoupper($state))
                    ->toggleable(),

                TextColumn::make('environment')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'live' => 'success',
                        'sandbox', 'test' => 'info',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (?string $state): string => ucfirst($state ?? 'sandbox'))
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('created_at')
                    ->label('Initiated')
                    ->dateTime('d M Y, H:i', timezone: config('training.display_timezone'))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        PaymentStatus::Pending->value => 'Pending',
                        PaymentStatus::Succeeded->value => 'Succeeded',
                        PaymentStatus::Failed->value => 'Failed',
                        PaymentStatus::Cancelled->value => 'Cancelled',
                        PaymentStatus::Refunded->value => 'Refunded',
                    ]),

                SelectFilter::make('reconciliation_status')
                    ->options([
                        ReconciliationStatus::Unreconciled->value => 'Unreconciled',
                        ReconciliationStatus::Matched->value => 'Matched / Reconciled',
                        ReconciliationStatus::Mismatched->value => 'Mismatched',
                        ReconciliationStatus::Flagged->value => 'Flagged for Review',
                        ReconciliationStatus::RequiresResolution->value => 'Requires staff resolution',
                    ]),

                SelectFilter::make('environment')
                    ->options([
                        'sandbox' => 'Sandbox',
                        'test' => 'Stripe test',
                        'live' => 'Live',
                        'local' => 'Local',
                    ]),

                SelectFilter::make('provider')
                    ->options([
                        'billplz' => 'Billplz',
                        'stripe' => 'Stripe (test only)',
                        'simulated' => 'Simulated',
                        'manual' => 'Manual',
                    ]),
            ])
            ->recordActions([
                ViewAction::make()->label('View'),

                Action::make('download_receipt')
                    ->authorize(fn (): bool => auth()->user()->can('payments.view'))
                    ->label('Download Receipt')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->color('gray')
                    ->visible(fn (Payment $record): bool => $record->status === PaymentStatus::Succeeded || $record->receipt !== null)
                    ->action(function (Payment $record) {
                        Gate::authorize('payments.view');
                        $receipt = $record->receipt;
                        if (! $receipt && $record->status === PaymentStatus::Succeeded) {
                            $receipt = ReceiptService::generateReceipt($record);
                        }

                        if (! $receipt) {
                            Notification::make()->title('Receipt not available')->danger()->send();

                            return;
                        }

                        return response()->download(
                            ReceiptService::getStoragePath($receipt),
                            "Receipt-{$receipt->number}.pdf",
                            ['Content-Type' => 'application/pdf']
                        );
                    }),

                ActionGroup::make([
                    Action::make('check_gateway')
                        ->authorize(fn (): bool => auth()->user()->can('payments.reconcile'))
                        ->label('Check Gateway')
                        ->icon(Heroicon::OutlinedArrowPath)
                        ->color('info')
                        ->visible(fn (Payment $record): bool => ($record->provider === 'stripe' && filled($record->checkout_session_id))
                            || ($record->provider === 'billplz' && filled($record->provider_bill_id)))
                        ->requiresConfirmation()
                        ->modalHeading('Verify provider payment state')
                        ->modalDescription('Query the payment provider and apply verified state with booking capacity checks.')
                        ->action(function (Payment $record): void {
                            Gate::authorize('payments.reconcile');
                            $results = PaymentReconciliationService::reconcileAll(paymentId: $record->id);
                            if ($results['provider_errors'] > 0) {
                                Notification::make()->title('Provider verification unavailable')->body('No payment success was assumed. Retry reconciliation.')->warning()->send();
                            } else {
                                Notification::make()->title('Gateway verification completed')->body('Review the payment and registration status for any resolution flags.')->success()->send();
                            }
                        }),

                    Action::make('request_refund')
                        ->authorize(fn (): bool => auth()->user()->can('refunds.manage'))
                        ->label('Request Refund')
                        ->icon(Heroicon::OutlinedReceiptRefund)
                        ->color('warning')
                        ->visible(function (Payment $record): bool {
                            if ($record->status !== PaymentStatus::Succeeded) {
                                return false;
                            }

                            $settled = $record->paid_amount_cents ?: $record->amount_cents;
                            $refunded = (int) $record->refunds()
                                ->whereIn('status', [RefundStatus::Approved, RefundStatus::Succeeded])
                                ->sum('amount_cents');

                            return $settled > $refunded;
                        })
                        ->modalHeading('Initiate Refund Request')
                        ->modalDescription(function (Payment $record) {
                            if ($record->provider === 'stripe') {
                                return 'Approve a Stripe test refund request. Submit it through the refund history action; only verified provider success completes the refund.';
                            }
                            $settled = $record->paid_amount_cents ?: $record->amount_cents;
                            $refunded = (int) $record->refunds()
                                ->whereIn('status', [RefundStatus::Approved, RefundStatus::Succeeded])
                                ->sum('amount_cents');
                            $remaining = number_format(($settled - $refunded) / 100, 2);

                            return "Submit a refund request for {$record->reference}. Settled: RM ".number_format($settled / 100, 2).", Max refundable: RM {$remaining}. Due to FPX non-reversibility, refund will be queued for manual bank transfer or Payment Order disbursement.";
                        })
                        ->schema([
                            TextInput::make('amount')
                                ->label('Refund amount (MYR)')
                                ->numeric()
                                ->required()
                                ->minValue(0.01)
                                ->default(function (Payment $record) {
                                    $settled = $record->paid_amount_cents ?: $record->amount_cents;
                                    $refunded = (int) $record->refunds()
                                        ->whereIn('status', [RefundStatus::Approved, RefundStatus::Succeeded])
                                        ->sum('amount_cents');

                                    return number_format(($settled - $refunded) / 100, 2, '.', '');
                                })
                                ->prefix('RM'),

                            Textarea::make('reason')
                                ->label('Refund reason / Justification')
                                ->required()
                                ->maxLength(1000),

                            TextInput::make('bank_code')
                                ->label('Beneficiary Bank (e.g. Maybank, CIMB)')
                                ->maxLength(100),

                            TextInput::make('bank_account_number')
                                ->label('Beneficiary Bank Account Number')
                                ->maxLength(100),

                            TextInput::make('payee_name')
                                ->label('Account Holder Name')
                                ->maxLength(255),

                            Checkbox::make('confirm')
                                ->label('I confirm this refund has been authorized according to company policy')
                                ->required(),
                        ])
                        ->action(function (Payment $record, array $data): void {
                            try {
                                Gate::authorize('refunds.manage');
                                $amountCents = (int) round(((float) $data['amount']) * 100);

                                RefundService::requestRefund(
                                    $record,
                                    $amountCents,
                                    $data['reason'],
                                    auth()->user(),
                                    $data['bank_code'] ?? null,
                                    $data['bank_account_number'] ?? null,
                                    $data['payee_name'] ?? null
                                );

                                Notification::make()->title('Refund request created and approved for disbursement')->success()->send();
                            } catch (PaymentException $e) {
                                Notification::make()->title('Cannot request refund')->body($e->getMessage())->danger()->send();
                            }
                        }),

                    Action::make('flag_for_review')
                        ->authorize(fn (): bool => auth()->user()->can('payments.reconcile'))
                        ->label('Flag for Review')
                        ->icon(Heroicon::OutlinedFlag)
                        ->color('danger')
                        ->visible(fn (Payment $record): bool => $record->reconciliation_status !== ReconciliationStatus::Flagged)
                        ->requiresConfirmation()
                        ->modalHeading('Flag Payment for Manual Reconciliation')
                        ->modalDescription('Mark this payment as flagged for reconciliation review by the finance department.')
                        ->schema([
                            TextInput::make('transfer_reference')->label('External transfer reference (if received)')->maxLength(120),
                            TextInput::make('transfer_amount')->label('Amount observed (MYR)')->requiredWith('transfer_reference')
                                ->rules(['nullable', 'regex:/^\d{1,10}(\.\d{1,2})?$/']),
                            DatePicker::make('transfer_date')->label('Bank statement date')
                                ->requiredWith('transfer_reference')->maxDate(now()),
                            Textarea::make('review_notes')
                                ->label('Investigation notes')
                                ->required()
                                ->maxLength(1000),
                        ])
                        ->action(function (Payment $record, array $data): void {
                            Gate::authorize('payments.reconcile');

                            DB::transaction(function () use ($record, $data): void {
                                $booking = $record->registration()->lockForUpdate()->first();
                                $record = Payment::whereKey($record->id)->lockForUpdate()->firstOrFail();
                                $evidence = filled($data['transfer_reference'] ?? null) ? [
                                    'method' => 'bank_transfer', 'reference' => $data['transfer_reference'],
                                    'observed_myr' => $data['transfer_amount'], 'statement_date' => $data['transfer_date'],
                                ] : null;
                                if ($booking && ! $booking->requiresResolution()) {
                                    $booking->update(['resolution_required' => true, 'resolution_reason' => 'Finance is reviewing payment evidence.']);
                                }
                                $record->update([
                                    'reconciliation_status' => ReconciliationStatus::Flagged,
                                    'metadata' => array_merge($record->metadata ?? [], [
                                        'review_notes' => $data['review_notes'],
                                        'transfer_evidence' => $evidence ?? ($record->metadata['transfer_evidence'] ?? null),
                                        'flagged_by' => auth()->id(),
                                        'flagged_at' => now()->toIso8601String(),
                                    ]),
                                ]);

                                AuditLog::create([
                                    'user_id' => auth()->id(),
                                    'event' => 'payment.flagged_for_review',
                                    'subject_type' => Payment::class,
                                    'subject_id' => $record->id,
                                    'metadata' => [
                                        'reference' => $record->reference,
                                        'notes' => $data['review_notes'],
                                        'transfer_evidence' => $evidence,
                                    ],
                                ]);
                            });

                            Notification::make()->title('Payment flagged for reconciliation review')->warning()->send();
                        }),
                ])->label('More'),
            ])
            ->headerActions([
                Action::make('export_csv')
                    ->authorize(fn (): bool => auth()->user()->can('payments.view') && auth()->user()->can('reports.export'))
                    ->label('Export Payments CSV')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->action(function (): StreamedResponse {
                        Gate::authorize('payments.view');
                        Gate::authorize('reports.export');

                        return response()->streamDownload(function () {
                            $handle = fopen('php://output', 'w');
                            SafeCsv::writeRow($handle, [
                                'Payment Reference',
                                'Registration Reference',
                                'Customer / Company',
                                'Customer Email',
                                'Amount (MYR)',
                                'Paid Amount (MYR)',
                                'Status',
                                'Gateway Provider',
                                'Gateway Bill ID',
                                'Gateway Transaction ID',
                                'Reconciliation Status',
                                'Environment',
                                'Paid At (MYT)',
                                'Initiated At (MYT)',
                            ]);

                            $payments = Payment::with([
                                'registration.company',
                                'registration.registrationParticipants.participant',
                                'registration.user',
                            ])->latest()->get();

                            foreach ($payments as $payment) {
                                SafeCsv::writeRow($handle, [
                                    $payment->reference,
                                    $payment->registration?->reference ?? '—',
                                    $payment->customerName(),
                                    $payment->customerEmail(),
                                    number_format($payment->amount_cents / 100, 2),
                                    number_format((in_array($payment->status, [PaymentStatus::Succeeded, PaymentStatus::Refunded], true) ? ($payment->paid_amount_cents ?: $payment->amount_cents) : 0) / 100, 2),
                                    $payment->status->value,
                                    $payment->provider,
                                    $payment->provider_bill_id ?? '',
                                    $payment->provider_transaction_id ?? '',
                                    $payment->reconciliation_status->value,
                                    $payment->environment,
                                    $payment->paid_at?->timezone(config('training.display_timezone'))->format('Y-m-d H:i:s') ?? '',
                                    $payment->created_at?->timezone(config('training.display_timezone'))->format('Y-m-d H:i:s') ?? '',
                                ]);
                            }

                            fclose($handle);
                        }, 'payments-export-'.now()->format('Ymd-His').'.csv', [
                            'Content-Type' => 'text/csv',
                        ]);
                    }),
            ])
            ->emptyStateHeading('No payment records')
            ->emptyStateDescription('Customer checkout transactions and payment settlements will appear here.')
            ->defaultSort('created_at', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            PaymentAttemptsRelationManager::class,
            RefundsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPayments::route('/'),
            'view' => ViewPayment::route('/{record}'),
        ];
    }
}
