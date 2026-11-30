<?php

namespace App\Enums;

enum ReservationStatus: string
{
    case Held = 'held';
    case Committed = 'committed';
    case Released = 'released';
    case Expired = 'expired';
}
