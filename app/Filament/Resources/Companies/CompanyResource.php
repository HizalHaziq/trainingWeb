<?php

namespace App\Filament\Resources\Companies;

use App\Enums\CompanyVerificationStatus;
use App\Enums\RegistrationStatus;
use App\Exceptions\BookingException;
use App\Filament\Resources\Companies\Pages\CreateCompany;
use App\Filament\Resources\Companies\Pages\EditCompany;
use App\Filament\Resources\Companies\Pages\ListCompanies;
use App\Filament\Resources\Companies\RelationManagers\CoordinatorsRelationManager;
use App\Filament\Resources\Companies\RelationManagers\EmployeesRelationManager;
use App\Filament\Resources\Companies\RelationManagers\ParticipantsRelationManager;
use App\Filament\Resources\Companies\RelationManagers\RegistrationsRelationManager;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\CompanyCoordinator;
use App\Services\CompanyVerificationService;
use App\Support\SafeCsv;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

class CompanyResource extends Resource
{
    protected static ?string $model = Company::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static string|UnitEnum|null $navigationGroup = 'Registrations';

    protected static ?string $navigationLabel = 'Companies';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 2;

    public static function getNavigationBadge(): ?string
    {
        if (! (auth()->user()?->can('companies.view') ?? false) || ! Company::supportsExtendedVerificationSchema()) {
            return null;
        }

        $pending = Company::where('verification_status', CompanyVerificationStatus::PendingVerification)->count();

        return $pending > 0 ? (string) $pending : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function form(Schema $schema): Schema
    {
        $components = [
            Section::make('Company profile')->columns(2)->columnSpanFull()->schema([
                TextInput::make('name')
                    ->label('Company name')
                    ->required()
                    ->maxLength(255),
                TextInput::make('registration_number')
                    ->label('Registration / SSM number')
                    ->unique(ignoreRecord: true)
                    ->maxLength(100)
                    ->helperText('Unique company registration number.'),
                TextInput::make('contact_person')
                    ->label('Primary contact person')
                    ->maxLength(255),
                TextInput::make('phone')
                    ->label('Telephone number')
                    ->tel()
                    ->maxLength(32),
                TextInput::make('billing_email')
                    ->label('Billing email')
                    ->email()
                    ->maxLength(255)
                    ->visible(fn () => auth()->user()?->can('payments.view') ?? true),
                Textarea::make('billing_address')
                    ->label('Billing address')
                    ->maxLength(1000)
                    ->columnSpanFull()
                    ->visible(fn () => auth()->user()?->can('payments.view') ?? true),
            ]),
        ];

        if (Company::supportsExtendedVerificationSchema()) {
            $components[] = Section::make('Verification & duplicate review')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    Select::make('verification_status')
                        ->label('Verification status')
                        ->options([
                            CompanyVerificationStatus::Verified->value => CompanyVerificationStatus::Verified->label(),
                            CompanyVerificationStatus::PendingVerification->value => CompanyVerificationStatus::PendingVerification->label(),
                            CompanyVerificationStatus::NeedsCorrection->value => CompanyVerificationStatus::NeedsCorrection->label(),
                            CompanyVerificationStatus::Rejected->value => CompanyVerificationStatus::Rejected->label(),
                            CompanyVerificationStatus::Inactive->value => CompanyVerificationStatus::Inactive->label(),
                        ])
                        ->default(CompanyVerificationStatus::Verified->value)
                        ->required(),
                    TextInput::make('submission_source')
                        ->label('Submission source')
                        ->formatStateUsing(fn (?string $state): string => match ($state) {
                            'company_portal_registration' => 'Company Portal registration',
                            'public_registration' => 'Public registration',
                            'historical' => 'Historical record',
                            default => 'Staff entry',
                        })
                        ->disabled()
                        ->dehydrated(false),
                    TextInput::make('verified_summary')
                        ->label('Verification audit')
                        ->formatStateUsing(function (?Company $record): string {
                            if (! $record || ! $record->verified_at) {
                                return 'Not verified yet';
                            }

                            $verifier = $record->verifiedByUser?->name ?? 'System / Historical';

                            return $record->verified_at->timezone(config('training.display_timezone'))->format('d M Y, H:i').' MYT by '.$verifier;
                        })
                        ->disabled()
                        ->dehydrated(false),
                    TextInput::make('potential_duplicate_summary')
                        ->label('Potential duplicate signal')
                        ->formatStateUsing(function (?Company $record): string {
                            if (! $record) {
                                return 'None';
                            }

                            if ($record->duplicateOf) {
                                return "Matched #{$record->duplicateOf->id}: {$record->duplicateOf->name}";
                            }

                            return $record->duplicate_review_flag ? 'Flagged for duplicate review' : 'No duplicate signal';
                        })
                        ->disabled()
                        ->dehydrated(false),
                    Textarea::make('duplicate_review_notes')
                        ->label('Duplicate / verification review notes')
                        ->rows(2)
                        ->columnSpanFull(),
                    Textarea::make('correction_notes')
                        ->label('Correction notes')
                        ->rows(2)
                        ->columnSpanFull()
                        ->visible(fn (?Company $record): bool => filled($record?->correction_notes) || $record?->needsCorrection() === true),
                    Textarea::make('rejection_reason')
                        ->label('Rejection reason')
                        ->rows(2)
                        ->columnSpanFull()
                        ->visible(fn (?Company $record): bool => filled($record?->rejection_reason) || $record?->isRejected() === true),
                    Textarea::make('recent_audit_trail')
                        ->label('Recent company audit trail')
                        ->rows(4)
                        ->columnSpanFull()
                        ->disabled()
                        ->dehydrated(false)
                        ->visible(fn (?Company $record): bool => $record !== null && $record->exists)
                        ->formatStateUsing(function (?Company $record): string {
                            if (! $record || ! $record->exists) {
                                return 'No audit entries yet.';
                            }

                            $logs = AuditLog::query()
                                ->with('user')
                                ->where('subject_type', Company::class)
                                ->where('subject_id', $record->id)
                                ->orderByDesc('id')
                                ->limit(8)
                                ->get();

                            if ($logs->isEmpty()) {
                                return 'No company review audit events recorded yet.';
                            }

                            return $logs->map(function (AuditLog $log): string {
                                $timestamp = $log->created_at?->timezone(config('training.display_timezone'))->format('d M Y H:i') ?? 'N/A';
                                $actor = $log->user?->name ?? 'Public / System';

                                return "[{$timestamp}] {$log->event} by {$actor}";
                            })->implode("\n");
                        }),
                ]);
        }

        return $schema->components($components);
    }

    public static function table(Table $table): Table
    {
        $supportsExtended = Company::supportsExtendedVerificationSchema();

        $columns = [
            TextColumn::make('name')
                ->label('Company name')
                ->searchable()
                ->sortable()
                ->weight('bold')
                ->wrap()
                ->description(fn (Company $record): string => $record->registration_number ? 'SSM / Reg: '.$record->registration_number : 'No SSM number recorded'),
            TextColumn::make('registration_number')
                ->label('SSM / Reg No')
                ->searchable()
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
        ];

        if ($supportsExtended) {
            $columns[] = TextColumn::make('verification_status')
                ->label('Verification status')
                ->badge()
                ->color(fn ($state): string => ($state instanceof CompanyVerificationStatus ? $state : CompanyVerificationStatus::tryFrom((string) $state))?->color() ?? 'gray')
                ->formatStateUsing(fn ($state): string => ($state instanceof CompanyVerificationStatus ? $state : CompanyVerificationStatus::tryFrom((string) $state))?->label() ?? 'Verified')
                ->sortable();

            $columns[] = TextColumn::make('duplicate_review_flag')
                ->label('Duplicate check')
                ->badge()
                ->color(fn (bool $state): string => $state ? 'warning' : 'gray')
                ->formatStateUsing(fn (bool $state, Company $record): string => $state
                    ? ($record->duplicateOf ? "Possible duplicate (#{$record->duplicateOf->id})" : 'Possible duplicate')
                    : 'Clear');

            $columns[] = TextColumn::make('submission_source')
                ->label('Source')
                ->badge()
                ->color(fn (?string $state): string => match ($state) {
                    'company_portal_registration' => 'primary',
                    'public_registration' => 'info',
                    default => 'gray',
                })
                ->formatStateUsing(fn (?string $state): string => match ($state) {
                    'company_portal_registration' => 'Company Portal registration',
                    'public_registration' => 'Public registration',
                    'historical' => 'Historical',
                    default => 'Staff',
                })
                ->toggleable(isToggledHiddenByDefault: true);
        }

        $columns = array_merge($columns, [
            TextColumn::make('contact_person')
                ->label('Primary contact')
                ->searchable()
                ->description(fn (Company $record): ?string => $record->phone),
            TextColumn::make('phone')
                ->label('Phone')
                ->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('pending_registrations_count')
                ->label('Pending bookings')
                ->badge()
                ->counts('pendingRegistrations')
                ->color(fn (int $state): string => $state > 0 ? 'warning' : 'gray'),
            TextColumn::make('registrations_count')
                ->counts('registrations')
                ->label('Total bookings')
                ->sortable(),
            TextColumn::make('participants_count')
                ->counts('participants')
                ->label('Sponsored participants')
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
        ]);

        $filters = [
            Filter::make('has_pending_approvals')
                ->label('Pending review required')
                ->query(function (Builder $query): Builder {
                    return $query->whereHas('registrations', function ($sub) {
                        $sub->where('status', RegistrationStatus::AwaitingApproval);
                    });
                }),
        ];

        if ($supportsExtended) {
            array_unshift(
                $filters,
                SelectFilter::make('verification_status')
                    ->label('Verification status')
                    ->options([
                        CompanyVerificationStatus::PendingVerification->value => 'Pending verification',
                        CompanyVerificationStatus::Verified->value => 'Verified',
                        CompanyVerificationStatus::NeedsCorrection->value => 'Needs correction',
                        CompanyVerificationStatus::Rejected->value => 'Rejected',
                        CompanyVerificationStatus::Inactive->value => 'Inactive',
                    ]),
                Filter::make('potential_duplicates')
                    ->label('Potential duplicates')
                    ->query(fn (Builder $q) => $q->where('duplicate_review_flag', true))
            );
        }

        $recordActions = [
            EditAction::make()->label('Review / Edit'),
        ];

        if ($supportsExtended) {
            $verificationActions = self::buildVerificationActions();
            $recordActions[] = $verificationActions[0];
            $recordActions[] = ActionGroup::make(array_slice($verificationActions, 1))->label('More');
        }

        return $table
            ->recordTitleAttribute('name')
            ->columns($columns)
            ->filters($filters)
            ->recordActions($recordActions)
            ->toolbarActions([
                Action::make('export_csv')
                    ->authorize(fn (): bool => auth()->user()->can('reports.export'))
                    ->label('Export directory CSV')
                    ->color('gray')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->action(function (): StreamedResponse {
                        Gate::authorize('reports.export');
                        $canViewBilling = auth()->user()->can('payments.view');
                        AuditLog::create([
                            'user_id' => auth()->id(),
                            'event' => 'companies.exported_csv',
                            'subject_type' => Company::class,
                            'subject_id' => 0,
                        ]);

                        $filename = 'companies-directory-'.now()->format('Ymd-His').'.csv';

                        return response()->streamDownload(function () use ($canViewBilling) {
                            $handle = fopen('php://output', 'w');
                            SafeCsv::writeRow($handle, ['ID', 'Company Name', 'SSM Registration No', 'Contact Person', 'Phone', 'Billing Email', 'Sponsored Participants', 'Total Registrations']);

                            Company::withCount(['participants', 'registrations'])->chunk(100, function ($companies) use ($handle, $canViewBilling) {
                                foreach ($companies as $c) {
                                    SafeCsv::writeRow($handle, [
                                        $c->id,
                                        $c->name,
                                        $c->registration_number ?? '',
                                        $c->contact_person ?? '',
                                        $c->phone ?? '',
                                        $canViewBilling ? ($c->billing_email ?? '') : '',
                                        $c->participants_count,
                                        $c->registrations_count,
                                    ]);
                                }
                            });

                            fclose($handle);
                        }, $filename, ['Content-Type' => 'text/csv']);
                    }),
            ])
            ->emptyStateHeading('No company submissions are awaiting review')
            ->emptyStateDescription('Companies submitted during corporate registration or added by staff appear here. Verified companies are available in the public corporate registration directory.')
            ->defaultSort('name');
    }

    /**
     * @return list<Action>
     */
    public static function buildVerificationActions(): array
    {
        return [
            Action::make('verify_company')
                ->authorize('update')
                ->label('Verify Company')
                ->color('success')
                ->icon(Heroicon::OutlinedCheckBadge)
                ->visible(fn (Company $record): bool => Company::supportsExtendedVerificationSchema() && ! $record->isVerified())
                ->requiresConfirmation()
                ->modalHeading('Verify Organization')
                ->modalDescription(fn (Company $record): string => "Mark \"{$record->name}\" as a verified organization? Verified organizations appear in the public registration directory for recurring corporate bookings.")
                ->schema([
                    Textarea::make('notes')
                        ->label('Verification notes (optional)')
                        ->maxLength(1000),
                ])
                ->action(function (Company $record, array $data): void {
                    try {
                        CompanyVerificationService::verify($record, auth()->user(), $data['notes'] ?? null);
                        Notification::make()->title('Organization verified')->success()->send();
                    } catch (BookingException $e) {
                        Notification::make()->title('Could not verify organization')->body($e->getMessage())->danger()->send();
                    }
                }),

            Action::make('request_corrections')
                ->authorize('update')
                ->label('Request correction')
                ->color('warning')
                ->icon(Heroicon::OutlinedExclamationCircle)
                ->visible(fn (Company $record): bool => Company::supportsExtendedVerificationSchema()
                    && in_array($record->resolvedVerificationStatus(), [CompanyVerificationStatus::PendingVerification, CompanyVerificationStatus::Verified], true))
                ->requiresConfirmation()
                ->modalHeading('Request Organization Corrections')
                ->modalDescription('Record what details need correction before this organization can be verified.')
                ->schema([
                    Textarea::make('notes')
                        ->label('Correction instructions')
                        ->required()
                        ->maxLength(1000),
                ])
                ->action(function (Company $record, array $data): void {
                    try {
                        CompanyVerificationService::requestCorrections($record, auth()->user(), (string) $data['notes']);
                        Notification::make()->title('Correction request recorded')->warning()->send();
                    } catch (BookingException $e) {
                        Notification::make()->title('Could not update organization')->body($e->getMessage())->danger()->send();
                    }
                }),

            Action::make('resolve_duplicate')
                ->authorize('update')
                ->label('Resolve duplicate')
                ->color('info')
                ->icon(Heroicon::OutlinedArrowsRightLeft)
                ->visible(fn (Company $record): bool => Company::supportsExtendedVerificationSchema()
                    && (! $record->isVerified() || $record->duplicate_review_flag))
                ->requiresConfirmation()
                ->modalHeading('Resolve Duplicate into Verified Organization')
                ->modalDescription(fn (Company $record): string => "Re-associate all registrations and participants from \"{$record->name}\" to an existing verified organization and mark this duplicate record inactive.")
                ->schema([
                    Select::make('target_company_id')
                        ->label('Target verified organization')
                        ->options(fn (Company $record): array => Company::query()
                            ->verified()
                            ->whereKeyNot($record->id)
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all())
                        ->default(fn (Company $record): ?int => $record->duplicate_of_company_id)
                        ->searchable()
                        ->required(),
                    Textarea::make('notes')
                        ->label('Resolution notes (optional)')
                        ->maxLength(1000),
                ])
                ->action(function (Company $record, array $data): void {
                    try {
                        $target = Company::query()->findOrFail((int) $data['target_company_id']);
                        CompanyVerificationService::resolveDuplicate($record, $target, auth()->user(), $data['notes'] ?? null);
                        Notification::make()->title('Duplicate resolved and registrations linked to verified company')->success()->send();
                    } catch (BookingException $e) {
                        Notification::make()->title('Could not resolve duplicate')->body($e->getMessage())->danger()->send();
                    }
                }),

            Action::make('reject_company')
                ->authorize('update')
                ->label('Reject')
                ->color('danger')
                ->icon(Heroicon::OutlinedXCircle)
                ->visible(fn (Company $record): bool => Company::supportsExtendedVerificationSchema()
                    && ! $record->isRejected())
                ->requiresConfirmation()
                ->modalHeading('Reject Organization Submission')
                ->modalDescription('Reject this organization submission? Linked registrations and seat reservations will be preserved for staff review.')
                ->schema([
                    Textarea::make('reason')
                        ->label('Rejection reason')
                        ->required()
                        ->maxLength(1000),
                ])
                ->action(function (Company $record, array $data): void {
                    try {
                        CompanyVerificationService::reject($record, auth()->user(), (string) $data['reason']);
                        Notification::make()->title('Organization rejected (linked registrations preserved)')->warning()->send();
                    } catch (BookingException $e) {
                        Notification::make()->title('Could not reject organization')->body($e->getMessage())->danger()->send();
                    }
                }),

            Action::make('deactivate_company')
                ->authorize('update')
                ->label('Deactivate')
                ->color('gray')
                ->icon(Heroicon::OutlinedArchiveBoxXMark)
                ->visible(fn (Company $record): bool => Company::supportsExtendedVerificationSchema()
                    && $record->isVerified())
                ->requiresConfirmation()
                ->modalHeading('Mark Organization Inactive')
                ->modalDescription('Mark this organization inactive so it no longer appears in public registration search? Historical registrations and certificates remain intact.')
                ->schema([
                    Textarea::make('reason')
                        ->label('Deactivation reason')
                        ->required()
                        ->maxLength(1000),
                ])
                ->action(function (Company $record, array $data): void {
                    try {
                        CompanyVerificationService::deactivate($record, auth()->user(), (string) $data['reason']);
                        Notification::make()->title('Organization marked inactive')->warning()->send();
                    } catch (BookingException $e) {
                        Notification::make()->title('Could not deactivate organization')->body($e->getMessage())->danger()->send();
                    }
                }),
        ];
    }

    public static function getRelations(): array
    {
        $relations = [
            RegistrationsRelationManager::class,
            ParticipantsRelationManager::class,
        ];

        if (CompanyCoordinator::supportsCompanyPortalSchema()) {
            array_unshift($relations, CoordinatorsRelationManager::class, EmployeesRelationManager::class);
        }

        return $relations;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCompanies::route('/'),
            'create' => CreateCompany::route('/create'),
            'edit' => EditCompany::route('/{record}/edit'),
        ];
    }
}
