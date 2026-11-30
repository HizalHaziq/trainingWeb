<?php

namespace App\Support;

use Filament\Forms\Components\TextInput;

class Myr
{
    public static function input(string $name, string $label): TextInput
    {
        return TextInput::make($name)->label($label)->prefix('RM')->numeric()->minValue(0)->maxValue(42949672.95)->step('0.01')
            ->rules(['regex:/^\d{1,8}(\.\d{1,2})?$/'])
            ->formatStateUsing(fn ($state) => $state === null ? null : number_format((int) $state / 100, 2, '.', ''))
            ->dehydrateStateUsing(fn ($state) => self::cents($state));
    }

    public static function cents(string|int|float|null $amount): ?int
    {
        if ($amount === null || $amount === '') {
            return null;
        }

        $parts = explode('.', (string) $amount, 2);

        return (int) $parts[0] * 100 + (int) str_pad($parts[1] ?? '', 2, '0');
    }
}
