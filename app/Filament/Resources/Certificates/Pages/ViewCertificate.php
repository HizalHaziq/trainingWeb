<?php

namespace App\Filament\Resources\Certificates\Pages;

use App\Filament\Resources\Certificates\CertificateResource;
use App\Services\CertificatePdfService;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;

class ViewCertificate extends ViewRecord
{
    protected static string $resource = CertificateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('downloadPdf')
                ->label('Download PDF')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('primary')
                ->action(fn () => CertificatePdfService::download($this->record)),

            Action::make('verifyPublic')
                ->label('Verify Online')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('gray')
                ->url(fn () => route('certificates.verify', ['verificationToken' => $this->record->verification_token]))
                ->openUrlInNewTab(),
        ];
    }
}
