<?php

namespace App\Filament\Widgets;

use Filament\Widgets\Widget;

class OperationsQuickLinks extends Widget
{
    protected static ?int $sort = 0;

    protected static bool $isLazy = false;

    protected string $view = 'filament.widgets.operations-quick-links';

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()?->can('dashboard.view') ?? false;
    }
}
