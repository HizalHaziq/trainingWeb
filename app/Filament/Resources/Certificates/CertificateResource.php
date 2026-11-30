<?php

namespace App\Filament\Resources\Certificates;

use App\Enums\CertificateSourceType;
use App\Enums\CertificateStatus;
use App\Exceptions\BookingException;
use App\Filament\Resources\Certificates\Pages\ListCertificates;
use App\Filament\Resources\Certificates\Pages\ViewCertificate;
use App\Models\Certificate;
use App\Services\CertificateEligibilityService;
use App\Services\CertificatePdfService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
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
use UnitEnum;

class CertificateResource extends Resource
{
    protected static ?string $model = Certificate::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Results & Finance';

    protected static ?string $navigationLabel = 'Certificates';

    protected static ?string $recordTitleAttribute = 'number';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Certificate Identification')->columns(2)->columnSpanFull()->schema([
                TextInput::make('number')
                    ->label('Certificate Number')
                    ->disabled(),

                TextInput::make('status')
                    ->label('Status')
                    ->formatStateUsing(fn ($state) => ucfirst($state instanceof BackedEnum ? $state->value : (string) $state))
                    ->disabled(),

                TextInput::make('verification_token')
                    ->label('Verification Token')
                    ->disabled(),

                TextInput::make('issued_at')
                    ->label('Issued At')
                    ->disabled(),

                TextInput::make('expires_at')
                    ->label('Expires At')
                    ->placeholder('Lifetime (No expiry)')
                    ->disabled(),

                TextInput::make('download_count')
                    ->label('Downloads')
                    ->disabled(),

                TextInput::make('source_type')
                    ->label('Issuance Method')
                    ->formatStateUsing(fn (?Certificate $record): string => $record?->resolvedSourceType()->label() ?? 'System PDF')
                    ->disabled(),
            ]),

            Section::make('Manual Upload Audit Metadata')
                ->columns(2)
                ->columnSpanFull()
                ->visible(fn (?Certificate $record): bool => $record !== null && $record->isManuallyUploaded())
                ->schema([
                    TextInput::make('uploadedBy.name')
                        ->label('Uploaded By Administrator')
                        ->formatStateUsing(fn (?Certificate $record): string => (string) ($record?->uploadedBy?->name ?? $record?->snapshot['uploaded_by_name'] ?? 'Authorized Staff'))
                        ->disabled(),
                    TextInput::make('uploaded_at')
                        ->label('Uploaded At')
                        ->disabled(),
                    TextInput::make('original_filename')
                        ->label('Original PDF Filename')
                        ->disabled(),
                    TextInput::make('malware_scan_status')
                        ->label('Malware Scan Status')
                        ->disabled(),
                    Textarea::make('manual_notes')
                        ->label('Upload Notes')
                        ->columnSpanFull()
                        ->disabled(),
                ]),

            Section::make('Credential Details (Snapshot)')->columns(2)->columnSpanFull()->schema([
                TextInput::make('snapshot.participant_name')
                    ->label('Recipient Full Name')
                    ->disabled(),

                TextInput::make('snapshot.company_name')
                    ->label('Company / Organization')
                    ->disabled(),

                TextInput::make('snapshot.training_title')
                    ->label('Course Title')
                    ->disabled(),

                TextInput::make('snapshot.session_dates')
                    ->label('Session Dates')
                    ->disabled(),

                TextInput::make('snapshot.instructor_name')
                    ->label('Lead Trainer')
                    ->disabled(),

                TextInput::make('snapshot.signatory_name')
                    ->label('Authorized Signatory')
                    ->disabled(),
            ]),

            Section::make('Revocation / Lifecycle Record')->columns(2)->columnSpanFull()->visible(fn ($record) => $record && ($record->revoked_at !== null || $record->reissue_reason !== null))->schema([
                TextInput::make('revoked_at')
                    ->label('Revoked Date')
                    ->disabled(),

                TextInput::make('revocation_reason')
                    ->label('Revocation Reason')
                    ->disabled(),

                TextInput::make('reissued_at')
                    ->label('Reissued Date')
                    ->disabled(),

                TextInput::make('reissue_reason')
                    ->label('Reissue Reason')
                    ->disabled(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('number')
                    ->label('Certificate #')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->fontFamily('mono')
                    ->weight('bold'),

                TextColumn::make('participant.full_name')
                    ->label('Participant')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Certificate $record) => $record->participant?->email),

                TextColumn::make('training.title')
                    ->label('Training Program')
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn (CertificateStatus $state): string => match ($state) {
                        CertificateStatus::Valid => 'success',
                        CertificateStatus::Revoked => 'danger',
                        CertificateStatus::Expired => 'warning',
                    })
                    ->formatStateUsing(fn ($state) => ucfirst($state->value)),

                TextColumn::make('source_type')
                    ->label('Source')
                    ->badge()
                    ->state(fn (Certificate $record): CertificateSourceType => $record->resolvedSourceType())
                    ->color(fn (CertificateSourceType $state): string => $state->color())
                    ->formatStateUsing(fn (CertificateSourceType $state): string => $state->label()),

                TextColumn::make('issued_at')
                    ->label('Issued')
                    ->date('d M Y')
                    ->sortable(),

                TextColumn::make('expires_at')
                    ->label('Expires')
                    ->date('d M Y')
                    ->placeholder('Lifetime')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('download_count')
                    ->label('Downloads')
                    ->sortable()
                    ->alignCenter()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('issued_at', 'desc')
            ->filters(array_values(array_filter([
                SelectFilter::make('status')
                    ->options([
                        'valid' => 'Valid',
                        'revoked' => 'Revoked',
                        'expired' => 'Expired',
                    ]),
                Certificate::supportsSourceMetadataSchema()
                    ? SelectFilter::make('source_type')
                        ->label('Issuance Method')
                        ->options([
                            CertificateSourceType::SystemGenerated->value => CertificateSourceType::SystemGenerated->label(),
                            CertificateSourceType::ManualUpload->value => CertificateSourceType::ManualUpload->label(),
                        ])
                    : null,
            ])))
            ->emptyStateHeading('No certificates have been issued yet')
            ->emptyStateDescription('Certificates appear here once participants are confirmed as completed and issued a certificate from Training Completions.')
            ->actions([
                ViewAction::make()->label('View'),

                Action::make('downloadPdf')
                    ->label('Download')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('primary')
                    ->action(fn (Certificate $record) => CertificatePdfService::download($record)),

                ActionGroup::make([
                    Action::make('verifyPublic')
                        ->label('Verify Link')
                        ->icon('heroicon-o-arrow-top-right-on-square')
                        ->color('gray')
                        ->url(fn (Certificate $record) => route('certificates.verify', ['verificationToken' => $record->verification_token]))
                        ->openUrlInNewTab(),

                    Action::make('revoke')
                        ->label('Revoke Certificate')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->databaseTransaction(false)
                        ->modalHeading('Revoke Certificate')
                        ->modalDescription('Are you sure you want to revoke this certificate? The public verification page will flag it as revoked.')
                        ->schema([
                            Textarea::make('reason')
                                ->label('Revocation Reason')
                                ->required()
                                ->maxLength(1000)
                                ->placeholder('e.g., Issued in error, failed post-course audit, plagiarism detected'),
                        ])
                        ->visible(fn (Certificate $record) => $record->isValid() && (auth()->user()?->can('certificates.manage') ?? false))
                        ->action(function (Certificate $record, array $data): void {
                            try {
                                CertificateEligibilityService::revokeCertificate($record, auth()->user(), $data['reason']);
                            } catch (BookingException $exception) {
                                Notification::make()->title('Certificate could not be revoked')
                                    ->body($exception->getMessage())->danger()->send();

                                return;
                            }

                            Notification::make()
                                ->title('Certificate Revoked')
                                ->body("Certificate {$record->number} has been officially revoked.")
                                ->danger()
                                ->send();
                        }),
                ])->label('More'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCertificates::route('/'),
            'view' => ViewCertificate::route('/{record}'),
        ];
    }
}
