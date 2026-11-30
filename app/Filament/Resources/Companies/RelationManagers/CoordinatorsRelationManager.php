<?php

namespace App\Filament\Resources\Companies\RelationManagers;

use App\Enums\CompanyCoordinatorRole;
use App\Enums\CompanyCoordinatorStatus;
use App\Exceptions\BookingException;
use App\Models\CompanyCoordinator;
use App\Services\CompanyAccountService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CoordinatorsRelationManager extends RelationManager
{
    protected static string $relationship = 'coordinators';

    protected static ?string $title = 'Company Portal Coordinators';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.name')
                    ->label('Representative')
                    ->searchable()
                    ->weight('bold')
                    ->description(fn (CompanyCoordinator $record): string => (string) ($record->user?->email ?? '')),
                TextColumn::make('position')
                    ->label('Position')
                    ->searchable(),
                TextColumn::make('role')
                    ->label('Portal role')
                    ->badge()
                    ->color('info')
                    ->formatStateUsing(fn (CompanyCoordinatorRole $state): string => $state->label()),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (CompanyCoordinatorStatus $state): string => $state->color())
                    ->formatStateUsing(fn (CompanyCoordinatorStatus $state): string => $state->label()),
                TextColumn::make('mfa_enabled')
                    ->label('MFA')
                    ->badge()
                    ->color(fn (bool $state): string => $state ? 'success' : 'gray')
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Enabled' : 'Off'),
                TextColumn::make('verified_at')
                    ->label('Verified')
                    ->dateTime('d M Y H:i')
                    ->placeholder('Pending'),
            ])
            ->headerActions([
                Action::make('add_approved_coordinator')
                    ->label('Add Approved Coordinator')
                    ->icon(Heroicon::OutlinedUserPlus)
                    ->color('primary')
                    ->visible(fn (): bool => auth()->user()?->can('companies.manage') ?? false)
                    ->schema([
                        TextInput::make('name')->label('Full name')->required()->maxLength(255),
                        TextInput::make('email')->label('Login email')->email()->required()->maxLength(255),
                        TextInput::make('position')->label('Position / title')->required()->maxLength(150),
                        TextInput::make('phone')->label('Phone number')->tel()->maxLength(32),
                        Select::make('role')
                            ->label('Portal role')
                            ->options([
                                CompanyCoordinatorRole::Coordinator->value => CompanyCoordinatorRole::Coordinator->label(),
                                CompanyCoordinatorRole::CertificateViewer->value => CompanyCoordinatorRole::CertificateViewer->label(),
                            ])
                            ->default(CompanyCoordinatorRole::Coordinator->value)
                            ->required(),
                        TextInput::make('password')
                            ->label('Initial strong password')
                            ->password()
                            ->required()
                            ->minLength(12)
                            ->maxLength(128),
                        Select::make('verification_method')
                            ->label('Verification method')
                            ->options(CompanyAccountService::VERIFICATION_METHODS)
                            ->default('authorization_letter')
                            ->required(),
                        Textarea::make('verification_notes')
                            ->label('Verification notes')
                            ->rows(2)
                            ->maxLength(1000),
                    ])
                    ->action(function (array $data): void {
                        try {
                            CompanyAccountService::addCoordinator(
                                company: $this->getOwnerRecord(),
                                data: $data,
                                actor: auth()->user(),
                                staffApproved: true,
                                verificationMethod: $data['verification_method'] ?? 'authorization_letter',
                                verificationNotes: $data['verification_notes'] ?? null,
                            );
                            Notification::make()->title('Approved company coordinator added')->success()->send();
                        } catch (BookingException $exception) {
                            Notification::make()->title('Could not add coordinator')->body($exception->getMessage())->danger()->send();
                        }
                    }),
            ])
            ->recordActions([
                Action::make('approve_coordinator')
                    ->label('Approve')
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->color('success')
                    ->visible(fn (CompanyCoordinator $record): bool => ($record->isPendingApproval() || $record->isSuspended())
                        && (auth()->user()?->can('companies.manage') ?? false))
                    ->requiresConfirmation()
                    ->modalHeading('Approve Company Coordinator')
                    ->modalDescription('Confirm that you have verified this representative\'s authority to act on behalf of the company.')
                    ->schema([
                        Select::make('verification_method')
                            ->label('Representative verification method')
                            ->options(CompanyAccountService::VERIFICATION_METHODS)
                            ->required(),
                        Textarea::make('notes')
                            ->label('Verification notes')
                            ->rows(2)
                            ->maxLength(1000),
                    ])
                    ->action(function (CompanyCoordinator $record, array $data): void {
                        try {
                            CompanyAccountService::approveCoordinator(
                                coordinator: $record,
                                staff: auth()->user(),
                                verificationMethod: (string) $data['verification_method'],
                                notes: $data['notes'] ?? null,
                            );
                            Notification::make()->title('Coordinator approved & company verified')->success()->send();
                        } catch (BookingException $exception) {
                            Notification::make()->title('Approval failed')->body($exception->getMessage())->danger()->send();
                        }
                    }),

                ActionGroup::make([
                    Action::make('reject_coordinator')
                        ->label('Reject Application')
                        ->icon(Heroicon::OutlinedXCircle)
                        ->color('danger')
                        ->visible(fn (CompanyCoordinator $record): bool => $record->isPendingApproval()
                            && (auth()->user()?->can('companies.manage') ?? false))
                        ->schema([
                            Textarea::make('reason')
                                ->label('Rejection reason')
                                ->required()
                                ->maxLength(1000),
                            Checkbox::make('also_reject_company')
                                ->label('Also mark the pending company submission as rejected')
                                ->default(false),
                        ])
                        ->action(function (CompanyCoordinator $record, array $data): void {
                            try {
                                CompanyAccountService::rejectCoordinator(
                                    coordinator: $record,
                                    staff: auth()->user(),
                                    reason: (string) $data['reason'],
                                    alsoRejectPendingCompany: (bool) ($data['also_reject_company'] ?? false),
                                );
                                Notification::make()->title('Coordinator application rejected')->warning()->send();
                            } catch (BookingException $exception) {
                                Notification::make()->title('Could not reject coordinator')->body($exception->getMessage())->danger()->send();
                            }
                        }),

                    Action::make('transfer_primary')
                        ->label('Replace departing primary coordinator')
                        ->authorize(fn (): bool => auth()->user()->can('companies.manage'))
                        ->visible(fn (CompanyCoordinator $record): bool => $record->isApproved() && ! $record->is_primary)
                        ->modalDescription('After verifying the succession, grant this representative primary access and suspend the departing account.')
                        ->schema([
                            Select::make('departing_id')->label('Departing primary coordinator')->required()
                                ->options(fn (CompanyCoordinator $record): array => $record->company->coordinators()->where('is_primary', true)
                                    ->with('user')->get()->mapWithKeys(fn ($coordinator): array => [$coordinator->id => $coordinator->user->email])->all()),
                            Textarea::make('reason')->label('Verification and reason')->required()->maxLength(500),
                        ])
                        ->action(function (CompanyCoordinator $record, array $data): void {
                            try {
                                CompanyAccountService::transferPrimary($record, (int) $data['departing_id'], auth()->user(), $data['reason']);
                                Notification::make()->title('Primary role transferred and departing access suspended')->success()->send();
                            } catch (BookingException $exception) {
                                Notification::make()->title($exception->getMessage())->danger()->send();
                            }
                        }),

                    Action::make('suspend_coordinator')
                        ->label('Suspend Access')
                        ->icon(Heroicon::OutlinedNoSymbol)
                        ->color('warning')
                        ->visible(fn (CompanyCoordinator $record): bool => $record->isApproved()
                            && (auth()->user()?->can('companies.manage') ?? false))
                        ->schema([
                            Textarea::make('reason')
                                ->label('Suspension reason')
                                ->required()
                                ->maxLength(1000),
                        ])
                        ->action(function (CompanyCoordinator $record, array $data): void {
                            try {
                                CompanyAccountService::suspendCoordinator($record, auth()->user(), (string) $data['reason']);
                                Notification::make()->title('Coordinator suspended')->warning()->send();
                            } catch (BookingException $exception) {
                                Notification::make()->title('Could not suspend coordinator')->body($exception->getMessage())->danger()->send();
                            }
                        }),

                    Action::make('assist_recovery')
                        ->label('Staff-Assisted Account Recovery')
                        ->icon(Heroicon::OutlinedKey)
                        ->color('info')
                        ->visible(fn (CompanyCoordinator $record): bool => $record->isApproved()
                            && (auth()->user()?->can('companies.manage') ?? false))
                        ->modalHeading('Staff-Assisted Coordinator Recovery')
                        ->modalDescription('After verifying the coordinator\'s identity through an approved MIROS channel, issue a one-time temporary password.')
                        ->schema([
                            Textarea::make('notes')
                                ->label('Out-of-band verification notes')
                                ->required()
                                ->maxLength(1000)
                                ->placeholder('e.g., Verified identity via corporate phone callback on official company line'),
                            Checkbox::make('reset_mfa')
                                ->label('Also reset MFA authenticator enrollment')
                                ->default(false),
                        ])
                        ->action(function (CompanyCoordinator $record, array $data): void {
                            try {
                                $tempPassword = CompanyAccountService::staffResetCoordinatorAccess(
                                    coordinator: $record,
                                    staff: auth()->user(),
                                    notes: (string) $data['notes'],
                                    resetMfa: (bool) ($data['reset_mfa'] ?? false),
                                );
                                Notification::make()
                                    ->title('Temporary Password Issued')
                                    ->body("Share securely via verified channel (shown once): {$tempPassword}")
                                    ->persistent()
                                    ->success()
                                    ->send();
                            } catch (BookingException $exception) {
                                Notification::make()->title('Recovery reset failed')->body($exception->getMessage())->danger()->send();
                            }
                        }),
                ])->label('More'),
            ])
            ->emptyStateHeading('No company portal coordinators')
            ->emptyStateDescription('Company representatives who apply for a Company Portal account appear here for MIROS staff verification.');
    }
}
