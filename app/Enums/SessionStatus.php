<?php

namespace App\Enums;

enum SessionStatus: string
{
    case Draft = 'draft';
    case Scheduled = 'scheduled';
    case Open = 'open';
    case Closed = 'closed';
    case Postponed = 'postponed';
    case Cancelled = 'cancelled';
    case Completed = 'completed';
}
