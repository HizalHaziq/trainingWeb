<?php

namespace App\Filament\Resources\Registrations\Pages;

use App\Enums\RegistrationStatus;
use App\Exceptions\BookingException;
use App\Filament\Resources\Registrations\RegistrationResource;
use App\Models\AuditLog;
use App\Models\Registration;
use App\Models\RegistrationParticipant;
use App\Services\BookingService;
use App\Services\NotificationService;
use App\Services\RegistrationWithdrawalService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ViewRegistration extends ViewRecord
{
    protected static string $resource = RegistrationResource::class;

    protected function resolveRecord(int|string $key): Model
    {
        return Registration::query()
            ->with([
                'session' => fn ($query) => $query->with(['training.category', 'venue', 'instructor'])->withSeatMetrics(),
                'company.verifiedByUser',
                'company.duplicateOf',
                'user',
                'registrationParticipants.participant',
                'payments',
                'latestPayment',
                'receipt',
                'seatReservation',
                'resolvedBy',
            ])
            ->findOrFail($key);
    }

    public function getTitle(): string
    {
        /** @var Registration $record */
        $record = $this->getRecord();

        return 'Review Registration — '.$record->reference;
    }

    public function getBreadcrumb(): string
    {
        return 'Review Registration';
    }

    public function getSubheading(): ?string
    {
        /** @var Registration $record */
        $record = $this->getRecord();

        return $record->sponsorshipLabel().' booking · '.($record->session?->training?->title ?? 'Training session');
    }

    public function approveAction(): Action
    {
        return Action::make('approve')
            ->record(fn (): Registration => $this->currentRegistration())
            ->authorize(fn (): bool => auth()->user()?->can('update', $this->currentRegistration()) ?? false)
            ->label('Approve Registration')
            ->color('success')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->visible(fn (): bool => ! $this->currentRegistration()->requiresCompanyApproval() && in_array($this->currentRegistration()->status, [
                RegistrationStatus::Pending,
                RegistrationStatus::AwaitingApproval,
            ], true))
            ->disabled(fn (): bool => $this->currentRegistration()->company !== null && ! $this->currentRegistration()->company->isVerified())
            ->requiresConfirmation()
            ->modalHeading('Approve Registration')
            ->modalDescription(function (): string {
                $record = $this->currentRegistration();

                return "Approving registration {$record->reference} ({$record->seat_count} participant(s)) may confirm the booking or move it to awaiting payment, depending on the applicable payment rules and verified seat capacity. This action does not verify the sponsoring company.";
            })
            ->schema([
                Hidden::make('reviewed_status')
                    ->default(fn (): string => $this->currentRegistration()->status->value)
                    ->rules(['required', Rule::enum(RegistrationStatus::class)]),
                Textarea::make('notes')
                    ->label('Administrative notes (optional)')
                    ->maxLength(1000),
            ])
            ->action(function (array $data): void {
                $record = $this->currentRegistration();
                Gate::authorize('update', $record);

                try {
                    BookingService::approve(
                        $record,
                        auth()->user(),
                        $data['notes'] ?? null,
                        reviewedStatus: RegistrationStatus::from($data['reviewed_status'])
                    );
                    $this->reloadRecord();
                    Notification::make()->title('Registration approved')->success()->send();
                } catch (BookingException $e) {
                    Notification::make()->title('Cannot approve registration')->body($e->getMessage())->danger()->send();
                }
            });
    }

    public function rejectAction(): Action
    {
        return Action::make('reject')
            ->record(fn (): Registration => $this->currentRegistration())
            ->authorize(fn (): bool => auth()->user()?->can('update', $this->currentRegistration()) ?? false)
            ->label('Reject Registration')
            ->color('danger')
            ->outlined()
            ->icon(Heroicon::OutlinedXCircle)
            ->visible(fn (): bool => ! in_array($this->currentRegistration()->status, [
                RegistrationStatus::Rejected,
                RegistrationStatus::Cancelled,
                RegistrationStatus::Completed,
            ], true))
            ->requiresConfirmation()
            ->modalHeading('Reject Registration')
            ->modalDescription(function (): string {
                $record = $this->currentRegistration();

                return "Rejecting registration {$record->reference} marks this booking as Rejected, cancels any pending payment record, and releases held seats immediately. A rejection reason is required.";
            })
            ->schema([
                Hidden::make('reviewed_status')
                    ->default(fn (): string => $this->currentRegistration()->status->value)
                    ->rules(['required', Rule::enum(RegistrationStatus::class)]),
                Textarea::make('reason')
                    ->label('Rejection reason')
                    ->required()
                    ->maxLength(1000),
            ])
            ->action(function (array $data): void {
                $record = $this->currentRegistration();
                Gate::authorize('update', $record);

                try {
                    BookingService::reject(
                        $record,
                        auth()->user(),
                        (string) $data['reason'],
                        reviewedStatus: RegistrationStatus::from($data['reviewed_status'])
                    );
                    $this->reloadRecord();
                    Notification::make()->title('Registration rejected')->warning()->send();
                } catch (BookingException $e) {
                    Notification::make()->title('Cannot reject registration')->body($e->getMessage())->danger()->send();
                }
            });
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('return_to_registrations')
                ->label('Return to Registrations')
                ->color('gray')
                ->outlined()
                ->icon(Heroicon::OutlinedArrowLeft)
                ->url(fn (): string => RegistrationResource::getUrl('index')),
            EditAction::make()
                ->label('Edit Notes')
                ->color('gray')
                ->outlined(),
            Action::make('trackingAccess')
                ->label('Manage tracking access')
                ->color('gray')
                ->outlined()
                ->icon(Heroicon::OutlinedKey)
                ->authorize(fn (): bool => Gate::allows('manageTrackingAccess', $this->currentRegistration()))
                ->url(fn (): string => route('staff.registration-tracking.show', $this->currentRegistration())),
            ActionGroup::make([
                Action::make('reviewWithdrawal')->label('Review participant withdrawal')
                    ->visible(fn (): bool => $this->pendingWithdrawals()->isNotEmpty())
                    ->authorize(fn (): bool => auth()->user()?->can('update', $this->currentRegistration()) ?? false)
                    ->schema([
                        Select::make('attendee')->label('Participant and withdrawal reason')->options(fn () => $this->pendingWithdrawals())->required(),
                        Select::make('decision')->options(['approve' => 'Approve and release seat', 'decline' => 'Decline request'])->required(),
                        Textarea::make('reason')->label('Staff decision notes')->required()->maxLength(500),
                    ])->action(function (array $data): void {
                        try {
                            RegistrationWithdrawalService::review(
                                $this->currentRegistration(), (int) $data['attendee'], auth()->user(),
                                $data['decision'] === 'approve', $data['reason'],
                            );
                            $this->reloadRecord();
                            Notification::make()->title('Withdrawal decision saved')->success()->send();
                        } catch (BookingException $exception) {
                            Notification::make()->title($exception->getMessage())->danger()->send();
                        }
                    }),
                Action::make('cancel')
                    ->record(fn (): Registration => $this->currentRegistration())
                    ->authorize(fn (): bool => auth()->user()?->can('update', $this->currentRegistration()) ?? false)
                    ->label('Cancel Registration')
                    ->color('danger')
                    ->icon(Heroicon::OutlinedNoSymbol)
                    ->visible(fn (): bool => ! in_array($this->currentRegistration()->status, [
                        RegistrationStatus::Cancelled,
                        RegistrationStatus::Rejected,
                        RegistrationStatus::Completed,
                    ], true))
                    ->requiresConfirmation()
                    ->modalHeading('Cancel Registration')
                    ->modalDescription('Provide a cancellation reason. Reserved seats will be released, and settled payments will be flagged for Finance review.')
                    ->schema([
                        Hidden::make('reviewed_status')
                            ->default(fn (): string => $this->currentRegistration()->status->value)
                            ->rules(['required', Rule::enum(RegistrationStatus::class)]),
                        Textarea::make('reason')
                            ->label('Cancellation reason')
                            ->required()
                            ->maxLength(1000),
                    ])
                    ->action(function (array $data): void {
                        $record = $this->currentRegistration();
                        Gate::authorize('update', $record);

                        try {
                            BookingService::cancel(
                                $record,
                                auth()->user(),
                                (string) $data['reason'],
                                reviewedStatus: RegistrationStatus::from($data['reviewed_status'])
                            );
                            $this->reloadRecord();
                            Notification::make()->title('Registration cancelled')->warning()->send();
                        } catch (BookingException $e) {
                            Notification::make()->title('Cannot cancel registration')->body($e->getMessage())->danger()->send();
                        }
                    }),
                Action::make('resend_email')
                    ->record(fn (): Registration => $this->currentRegistration())
                    ->authorize(fn (): bool => auth()->user()?->can('update', $this->currentRegistration()) ?? false)
                    ->label(fn (): string => in_array(config('mail.default'), ['array', 'log'], true) ? 'Prepare local notification' : 'Resend email')
                    ->color('gray')
                    ->icon(Heroicon::OutlinedEnvelope)
                    ->requiresConfirmation()
                    ->modalHeading(fn (): string => in_array(config('mail.default'), ['array', 'log'], true) ? 'Prepare status notification' : 'Resend status notification')
                    ->modalDescription(function (): string {
                        $record = $this->currentRegistration();

                        return in_array(config('mail.default'), ['array', 'log'], true)
                            ? "Prepare the latest status notification for registration {$record->reference}? External email delivery is unavailable, so this will not send a message to the participant’s inbox."
                            : "Resend the latest status notification for registration {$record->reference}?";
                    })
                    ->action(function (): void {
                        $record = $this->currentRegistration();
                        Gate::authorize('update', $record);

                        $delivery = match ($record->status) {
                            RegistrationStatus::Confirmed => NotificationService::sendRegistrationConfirmed($record, resend: true),
                            RegistrationStatus::AwaitingPayment => NotificationService::sendPendingPaymentInstructions($record, resend: true),
                            RegistrationStatus::Rejected => NotificationService::sendRegistrationRejected($record, resend: true),
                            RegistrationStatus::Cancelled => NotificationService::sendRegistrationCancelled($record, resend: true),
                            default => NotificationService::sendRegistrationReceived($record, resend: true),
                        };

                        AuditLog::create([
                            'user_id' => auth()->id(),
                            'event' => $delivery?->status === 'sent' ? 'registration.email_resent' : 'registration.email_resend_failed',
                            'subject_type' => Registration::class,
                            'subject_id' => $record->id,
                            'metadata' => ['reference' => $record->reference, 'status' => $record->status->value],
                        ]);

                        if ($delivery?->status === 'sent') {
                            Notification::make()
                                ->title(in_array(config('mail.default'), ['array', 'log'], true) ? 'Notification prepared locally' : 'Notification submitted for delivery')
                                ->body(in_array(config('mail.default'), ['array', 'log'], true) ? 'External email delivery is unavailable. No message was sent to the participant’s inbox.' : null)
                                ->success()->send();
                        } else {
                            Notification::make()->title('Notification delivery failed')->body('The notification could not be delivered. Its outbox entry is retained for retry.')->danger()->send();
                        }
                    }),
                Action::make('simulate_payment')
                    ->record(fn (): Registration => $this->currentRegistration())
                    ->authorize(fn (): bool => auth()->user()?->can('payments.reconcile') ?? false)
                    ->label('Record Payment (Simulated)')
                    ->color('primary')
                    ->icon(Heroicon::OutlinedBanknotes)
                    ->visible(function (): bool {
                        $record = $this->currentRegistration();

                        return ! app()->isProduction()
                            && ! $record->requiresCompanyApproval()
                            && $record->total_cents > 0
                            && in_array($record->status, [RegistrationStatus::Pending, RegistrationStatus::AwaitingPayment], true)
                            && config('training.payment_mode') === 'simulated';
                    })
                    ->requiresConfirmation()
                    ->modalHeading('Simulate Payment Receipt')
                    ->modalDescription(function (): string {
                        $record = $this->currentRegistration();

                        return "Simulate receiving payment of {$record->totalFeeLabel()} for {$record->reference}? This will confirm the booking.";
                    })
                    ->action(function (): void {
                        if (app()->isProduction()) {
                            Notification::make()->title('Simulated payments are disabled in production')->danger()->send();

                            return;
                        }

                        try {
                            Gate::authorize('payments.reconcile');
                            BookingService::simulatePayment($this->currentRegistration(), auth()->user());
                            $this->reloadRecord();
                            Notification::make()->title('Simulated payment recorded; booking confirmed')->success()->send();
                        } catch (BookingException $e) {
                            Notification::make()->title('Cannot record payment')->body($e->getMessage())->danger()->send();
                        }
                    }),
            ])
                ->label('More')
                ->button()
                ->color('gray')
                ->outlined(),
        ];
    }

    private function currentRegistration(): Registration
    {
        /** @var Registration $record */
        $record = $this->getRecord();

        return $record;
    }

    /** @return Collection<int, string> */
    private function pendingWithdrawals(): Collection
    {
        if (! RegistrationParticipant::supportsWithdrawal() || ! $this->currentRegistration()->isConfirmed()) {
            return collect();
        }

        return $this->currentRegistration()->registrationParticipants
            ->filter(fn (RegistrationParticipant $attendee): bool => $attendee->withdrawal_requested_at !== null
                && $attendee->withdrawn_at === null && $attendee->withdrawal_declined_at === null)
            ->mapWithKeys(fn (RegistrationParticipant $attendee): array => [
                $attendee->id => $attendee->participant->full_name.' · '.$attendee->withdrawal_reason,
            ])->toBase();
    }

    private function reloadRecord(): void
    {
        $this->record = $this->resolveRecord($this->currentRegistration()->getKey());
    }
}
