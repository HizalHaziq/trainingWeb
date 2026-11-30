<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\OperationsQuickLinks;
use App\Filament\Widgets\RecentRegistrations;
use App\Filament\Widgets\UpcomingSessions;
use App\Filament\Widgets\WorkQueue;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected static ?string $title = 'Dashboard';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('dashboard.view') ?? false;
    }

    public function getWidgets(): array
    {
        return [
            OperationsQuickLinks::class,
            WorkQueue::class,
            UpcomingSessions::class,
            RecentRegistrations::class,
        ];
    }

    public function getColumns(): int|array
    {
        return 1;
    }

    public function getSubheading(): ?string
    {
        return 'Welcome to MIROS Training Portal, '.auth()->user()?->name.'. Manage training programmes, registrations and administrative tasks.';
    }
}
