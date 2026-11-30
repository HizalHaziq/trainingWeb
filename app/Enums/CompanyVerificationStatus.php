<?php

namespace App\Enums;

enum CompanyVerificationStatus: string
{
    case PendingVerification = 'pending_verification';
    case Verified = 'verified';
    case NeedsCorrection = 'needs_correction';
    case Rejected = 'rejected';
    case Inactive = 'inactive';

    public function label(): string
    {
        return match ($this) {
            self::PendingVerification => 'Pending verification',
            self::Verified => 'Verified',
            self::NeedsCorrection => 'Needs correction',
            self::Rejected => 'Rejected',
            self::Inactive => 'Inactive',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Verified => 'success',
            self::PendingVerification, self::NeedsCorrection => 'warning',
            self::Rejected => 'danger',
            self::Inactive => 'gray',
        };
    }

    public function isSelectableByPublic(): bool
    {
        return $this === self::Verified;
    }
}
