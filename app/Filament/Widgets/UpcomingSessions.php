<?php

namespace App\Filament\Widgets;

use App\Enums\SessionStatus;
use App\Filament\Resources\TrainingSessions\TrainingSessionResource;
use App\Models\TrainingSession;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class UpcomingSessions extends TableWidget
{
    protected static ?int $sort = 4;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()?->can('sessions.view') ?? false;
    }

    public function table(Table $table): Table
    {
        return $table->heading('Upcoming sessions')
            ->description('Next scheduled sessions in Malaysia Time (MYT).')
            ->query(
                TrainingSession::query()
                    ->with(['training', 'venue'])
                    ->withSeatMetrics()
                    ->where('starts_at', '>', now())
                    ->whereIn('status', [SessionStatus::Scheduled, SessionStatus::Open, SessionStatus::Closed])
                    ->orderBy('starts_at')
            )
            ->columns([
                TextColumn::make('starts_at')
                    ->label('Date')
                    ->state(fn (TrainingSession $record): string => $record->displayDate())
                    ->description(fn (TrainingSession $record): string => $record->displayTime())
                    ->weight('semibold')
                    ->wrap(false),
                TextColumn::make('training.title')
                    ->label('Training Programme')
                    ->weight('bold')
                    ->wrap(),
                TextColumn::make('venue.name')
                    ->label('Location')
                    ->state(fn (TrainingSession $record): string => $record->locationLabel())
                    ->wrap()
                    ->visibleFrom('md'),
                TextColumn::make('fee')
                    ->label('Fee')
                    ->state(fn (TrainingSession $record): string => $record->feeLabel())
                    ->alignEnd()
                    ->wrap(false)
                    ->visibleFrom('lg'),
                TextColumn::make('capacity')
                    ->label('Seats')
                    ->state(fn (TrainingSession $record): string => $record->seatsSummaryLabel())
                    ->color(fn (TrainingSession $record): ?string => $record->availableSeats() <= 0 ? 'danger' : null)
                    ->wrap(false),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->state(fn (TrainingSession $record): string => $record->operationalStatus()['label'])
                    ->color(fn (TrainingSession $record): string => $record->operationalStatus()['color']),
            ])
            ->recordActions([
                Action::make('view_session')
                    ->label('View Session')
                    ->icon(Heroicon::OutlinedEye)
                    ->visible(fn (): bool => auth()->user()?->can('sessions.view') ?? false)
                    ->url(fn (TrainingSession $record): string => TrainingSessionResource::getUrl('view', ['record' => $record])),
            ])
            ->paginated([5, 10, 25])->defaultPaginationPageOption(5)
            ->emptyStateHeading('No upcoming sessions scheduled')
            ->emptyStateDescription('Create a new training session to open public registration dates.');
    }
}
