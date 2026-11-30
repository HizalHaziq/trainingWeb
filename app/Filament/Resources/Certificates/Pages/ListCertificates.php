<?php

namespace App\Filament\Resources\Certificates\Pages;

use App\Enums\RegistrationStatus;
use App\Exceptions\BookingException;
use App\Filament\Resources\Certificates\CertificateResource;
use App\Models\RegistrationParticipant;
use App\Models\Training;
use App\Models\TrainingSession;
use App\Services\CertificateEligibilityService;
use App\Support\SafeCsv;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListCertificates extends ListRecords
{
    protected static string $resource = CertificateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('uploadManualCertificate')
                ->label('Upload Manual Certificate')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('warning')
                ->visible(fn (): bool => auth()->user()?->can('certificates.manage') ?? false)
                ->modalHeading('Upload Manually Prepared Certificate PDF')
                ->modalDescription('Upload an authorized, completed certificate PDF for an eligible participant. All completion and approval eligibility rules are strictly enforced; existing certificates cannot be overwritten.')
                ->schema([
                    Select::make('training_id')
                        ->label('Training Programme')
                        ->options(fn (): array => Training::query()->orderBy('title')->pluck('title', 'id')->all())
                        ->searchable()
                        ->live()
                        ->afterStateUpdated(function (Set $set): void {
                            $set('training_session_id', null);
                            $set('registration_participant_id', null);
                        })
                        ->required(),
                    Select::make('training_session_id')
                        ->label('Training Session')
                        ->options(function (Get $get): array {
                            $trainingId = $get('training_id');
                            if (! $trainingId) {
                                return [];
                            }

                            return TrainingSession::query()
                                ->where('training_id', (int) $trainingId)
                                ->orderByDesc('starts_at')
                                ->get()
                                ->mapWithKeys(fn (TrainingSession $s): array => [
                                    $s->id => $s->starts_at->timezone(config('training.display_timezone'))->format('d M Y').' — '.ucfirst($s->status->value),
                                ])
                                ->all();
                        })
                        ->live()
                        ->afterStateUpdated(fn (Set $set) => $set('registration_participant_id', null))
                        ->required(),
                    Select::make('registration_participant_id')
                        ->label('Eligible Participant')
                        ->options(function (Get $get): array {
                            $sessionId = $get('training_session_id');
                            if (! $sessionId) {
                                return [];
                            }

                            return RegistrationParticipant::query()
                                ->whereHas('registration', function ($q) use ($sessionId): void {
                                    $q->where('training_session_id', (int) $sessionId)
                                        ->whereIn('status', [RegistrationStatus::Confirmed, RegistrationStatus::Completed]);
                                })
                                ->whereDoesntHave('certificate')
                                ->with(['participant', 'registration.company', 'completionRecord', 'evaluation'])
                                ->get()
                                ->mapWithKeys(function (RegistrationParticipant $rp): array {
                                    $eval = CertificateEligibilityService::evaluate($rp);
                                    $statusTag = $eval['is_eligible'] ? '[Eligible]' : '[Ineligible]';
                                    $company = $rp->registration->companyDisplayName();
                                    $suffix = $company ? " ({$company})" : '';

                                    return [$rp->id => "{$statusTag} {$rp->participant->full_name}{$suffix} — {$rp->participant->email}"];
                                })
                                ->all();
                        })
                        ->searchable()
                        ->required()
                        ->helperText('Only participants who meet all MIROS completion and approval criteria can be issued a certificate.'),
                    DatePicker::make('issued_at')
                        ->label('Certificate Issue Date')
                        ->default(now()->toDateString())
                        ->required(),
                    DatePicker::make('expires_at')
                        ->label('Expiry Date (Optional)')
                        ->helperText('Leave blank to use programme default validity or lifetime validity.'),
                    TextInput::make('certificate_number')
                        ->label('Certificate Number (Optional)')
                        ->maxLength(80)
                        ->helperText('Leave blank to auto-generate the next official MIROS certificate number.'),
                    FileUpload::make('certificate_pdf')
                        ->label('Certificate PDF File')
                        ->disk('local')
                        ->directory('tmp/manual-certificate-uploads')
                        ->visibility('private')
                        ->acceptedFileTypes(['application/pdf'])
                        ->maxSize(5120)
                        ->required()
                        ->helperText('Static PDF only (max 5 MB, no scripts, forms, encryption, or embedded files). Stored privately.'),
                    Textarea::make('manual_notes')
                        ->label('Issuance Notes (Optional)')
                        ->rows(2)
                        ->maxLength(1000),
                ])
                ->action(function (array $data): void {
                    $disk = Storage::disk('local');
                    $tempRelativePath = (string) ($data['certificate_pdf'] ?? '');
                    $tempAbsPath = $tempRelativePath !== '' ? $disk->path($tempRelativePath) : '';

                    try {
                        if ($tempRelativePath === '' || ! is_file($tempAbsPath)) {
                            throw new BookingException('The uploaded certificate PDF could not be located.');
                        }

                        $regPart = RegistrationParticipant::query()->findOrFail((int) $data['registration_participant_id']);
                        $uploaded = new UploadedFile(
                            path: $tempAbsPath,
                            originalName: basename($tempAbsPath),
                            mimeType: 'application/pdf',
                            error: UPLOAD_ERR_OK,
                            test: true
                        );

                        $certificate = CertificateEligibilityService::issueManualCertificate(
                            regPart: $regPart,
                            actor: auth()->user(),
                            uploadedPdf: $uploaded,
                            options: [
                                'issued_at' => $data['issued_at'] ?? null,
                                'expires_at' => $data['expires_at'] ?? null,
                                'certificate_number' => $data['certificate_number'] ?? null,
                                'manual_notes' => $data['manual_notes'] ?? null,
                            ]
                        );

                        Notification::make()
                            ->title('Manual Certificate Uploaded & Issued')
                            ->body("Certificate {$certificate->number} has been validated, stored privately, and issued.")
                            ->success()
                            ->send();
                    } catch (BookingException $exception) {
                        Notification::make()
                            ->title('Manual Certificate Upload Rejected')
                            ->body($exception->getMessage())
                            ->danger()
                            ->send();
                    } finally {
                        if ($tempRelativePath !== '' && $disk->exists($tempRelativePath)) {
                            $disk->delete($tempRelativePath);
                        }
                    }
                }),

            Action::make('manageCompletions')
                ->label('Session Completions')
                ->icon('heroicon-o-check-badge')
                ->color('primary')
                ->url(fn () => route('filament.admin.pages.completions')),

            Action::make('exportCsv')
                ->label('Export Registry (CSV)')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->authorize('reports.export')
                ->action(fn () => $this->exportCsv()),
        ];
    }

    protected function exportCsv(): StreamedResponse
    {
        Gate::authorize('reports.export');
        $records = $this->getFilteredTableQuery()->with(['participant', 'training', 'session'])->get();

        return response()->streamDownload(function () use ($records) {
            $handle = fopen('php://output', 'w');
            SafeCsv::writeRow($handle, [
                'Certificate Number',
                'Source',
                'Status',
                'Participant Name',
                'Participant Email',
                'Training Program',
                'Session Dates',
                'Issued Date',
                'Expiry Date',
                'Download Count',
            ]);

            foreach ($records as $cert) {
                SafeCsv::writeRow($handle, [
                    $cert->number,
                    $cert->resolvedSourceType()->label(),
                    $cert->status->value,
                    $cert->snapshot['participant_name'] ?? $cert->participant?->full_name,
                    $cert->participant?->email,
                    $cert->snapshot['training_title'] ?? $cert->training?->title,
                    $cert->snapshot['session_dates'] ?? ($cert->session ? $cert->session->starts_at->format('Y-m-d') : ''),
                    $cert->issued_at?->format('Y-m-d'),
                    $cert->expires_at?->format('Y-m-d') ?? 'Lifetime',
                    $cert->download_count,
                ]);
            }

            fclose($handle);
        }, 'certificate-registry-'.date('Ymd-His').'.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }
}
