<?php

namespace App\Enums;

enum CompanyCoordinatorRole: string
{
    case PrimaryCoordinator = 'primary_coordinator';
    case Coordinator = 'coordinator';
    case CertificateViewer = 'certificate_viewer';

    public function label(): string
    {
        return match ($this) {
            self::PrimaryCoordinator => 'Primary Coordinator',
            self::Coordinator => 'Training Coordinator',
            self::CertificateViewer => 'Certificate Viewer',
        };
    }

    public function canManageEmployees(): bool
    {
        return in_array($this, [self::PrimaryCoordinator, self::Coordinator], true);
    }

    public function canRegisterTraining(): bool
    {
        return in_array($this, [self::PrimaryCoordinator, self::Coordinator], true);
    }

    public function canDownloadCertificates(): bool
    {
        return true;
    }

    public function canManageCoordinators(): bool
    {
        return $this === self::PrimaryCoordinator;
    }

    public function canEditCompanyProfile(): bool
    {
        return $this === self::PrimaryCoordinator;
    }
}
