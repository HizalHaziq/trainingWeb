<?php

namespace App\Enums;

enum StaffRole: string
{
    case SuperAdministrator = 'super_administrator';
    case TrainingAdministrator = 'training_administrator';
    case RegistrationStaff = 'registration_staff';
    case FinanceStaff = 'finance_staff';
    case Participant = 'participant';

    public function label(): string
    {
        return str($this->value)->replace('_', ' ')->title()->toString();
    }
}
