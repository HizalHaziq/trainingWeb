<?php

namespace App\Enums;

enum ReconciliationStatus: string
{
    case Unreconciled = 'unreconciled';
    case Matched = 'matched';
    case Mismatched = 'mismatched';
    case Flagged = 'flagged';
    case RequiresResolution = 'requires_resolution';

    public function label(): string
    {
        return match ($this) {
            self::Unreconciled => 'Unreconciled',
            self::Matched => 'Reconciled & Matched',
            self::Mismatched => 'Discrepancy / Mismatch',
            self::Flagged => 'Flagged for Review',
            self::RequiresResolution => 'Requires Staff Resolution',
        };
    }
}
