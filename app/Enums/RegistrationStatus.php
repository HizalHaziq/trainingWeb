<?php

namespace App\Enums;

enum RegistrationStatus: string
{
    case Pending = 'pending';
    case AwaitingPayment = 'awaiting_payment';
    case AwaitingApproval = 'awaiting_approval';
    case Confirmed = 'confirmed';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
    case Completed = 'completed';
}
