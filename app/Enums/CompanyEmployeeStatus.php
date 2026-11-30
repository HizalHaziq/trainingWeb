<?php

namespace App\Enums;

enum CompanyEmployeeStatus: string
{
    case Active = 'active';
    case Former = 'former';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active Employee',
            self::Former => 'Former Employee',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Former => 'gray',
        };
    }
}
