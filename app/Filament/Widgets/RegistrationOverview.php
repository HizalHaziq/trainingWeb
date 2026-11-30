<?php

namespace App\Filament\Widgets;

use App\Enums\RegistrationStatus;
use App\Models\Registration;
use App\Models\RegistrationParticipant;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class RegistrationOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 2;

    protected ?string $heading = 'Registration operations';

    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        return auth()->user()?->can('registrations.view') ?? false;
    }

    protected function getStats(): array
    {
        $activeRegistrations = Registration::whereIn('status', [
            RegistrationStatus::Pending,
            RegistrationStatus::AwaitingPayment,
            RegistrationStatus::AwaitingApproval,
            RegistrationStatus::Confirmed,
        ])->count();

        $pendingApprovals = Registration::where('status', RegistrationStatus::AwaitingApproval)->count();
        $awaitingPayment = Registration::where('status', RegistrationStatus::AwaitingPayment)->count();

        $confirmedParticipants = RegistrationParticipant::whereHas('registration', function ($q) {
            $q->whereIn('status', [RegistrationStatus::Confirmed, RegistrationStatus::Completed]);
        })->count();

        return [
            Stat::make('Active registrations', (string) $activeRegistrations)
                ->description('Pending, review & confirmed')
                ->icon('heroicon-o-clipboard-document-list'),

            Stat::make('Pending approvals', (string) $pendingApprovals)
                ->description('Corporate review required')
                ->color($pendingApprovals > 0 ? 'warning' : 'gray')
                ->icon('heroicon-o-building-office-2'),

            Stat::make('Awaiting payment', (string) $awaitingPayment)
                ->description('Unsettled applications')
                ->color($awaitingPayment > 0 ? 'warning' : 'gray')
                ->icon('heroicon-o-banknotes'),

            Stat::make('Confirmed participants', (string) $confirmedParticipants)
                ->description('Seats committed for delivery')
                ->color('success')
                ->icon('heroicon-o-check-badge'),
        ];
    }
}
