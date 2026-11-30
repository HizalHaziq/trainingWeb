<?php

namespace App\Enums;

enum CertificateSourceType: string
{
    case SystemGenerated = 'system_generated';
    case ManualUpload = 'manual_upload';

    public function label(): string
    {
        return match ($this) {
            self::SystemGenerated => 'System PDF',
            self::ManualUpload => 'Manual Upload',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::SystemGenerated => 'info',
            self::ManualUpload => 'warning',
        };
    }
}
