<?php

namespace App\Filament\Widgets;

use App\Enums\RegistrationStatus;
use App\Enums\SessionStatus;
use App\Enums\TrainingStatus;
use App\Models\Registration;
use App\Models\Training;
use App\Models\TrainingSession;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TrainingOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $heading = 'Programme & capacity overview';

    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        return auth()->user()?->can('trainings.view') ?? false;
    }

    protected function getStats(): array
    {
        $upcomingSessionModels = TrainingSession::upcoming()->get();
        $totalCapacity = $upcomingSessionModels->sum('capacity');
        $reservedSeats = (int) Registration::whereIn('training_session_id', $upcomingSessionModels->pluck('id'))
            ->whereIn('status', [
                RegistrationStatus::Confirmed,
                RegistrationStatus::Completed,
                RegistrationStatus::AwaitingApproval,
                RegistrationStatus::AwaitingPayment,
                RegistrationStatus::Pending,
            ])
            ->sum('seat_count');
        $availableSeats = max(0, $totalCapacity - $reservedSeats);

        return [
            Stat::make('Training programmes', (string) Training::count())
                ->description('All active programme records')
                ->icon('heroicon-o-academic-cap'),

            Stat::make('Published programmes', (string) Training::where('status', TrainingStatus::Published)->count())
                ->description('Active in public catalogue')
                ->color('success')
                ->icon('heroicon-o-check-badge'),

            Stat::make('Upcoming sessions', (string) TrainingSession::upcoming()->count())
                ->description('Active scheduled delivery')
                ->icon('heroicon-o-calendar-days'),

            Stat::make('Completed sessions', (string) TrainingSession::where('status', SessionStatus::Completed)->count())
                ->description('Concluded training runs')
                ->icon('heroicon-o-check-circle'),

            Stat::make('Seat capacity (Upcoming)', "{$reservedSeats} reserved / {$availableSeats} open")
                ->description("Total capacity: {$totalCapacity} seats")
                ->color($availableSeats > 0 ? 'info' : 'warning')
                ->icon('heroicon-o-user-group'),
        ];
    }
}
