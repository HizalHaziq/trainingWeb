<?php

namespace App\Enums;

enum RefundStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Succeeded = 'succeeded';
    case Failed = 'failed';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending Review',
            self::Approved => 'Approved (Awaiting Disbursement)',
            self::Succeeded => 'Refunded / Disbursed',
            self::Failed => 'Failed',
            self::Rejected => 'Rejected',
        };
    }
}
