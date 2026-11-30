<?php

namespace App\Filament\Resources\TrainingSessions\Pages;

use App\Enums\SessionStatus;
use App\Filament\Resources\TrainingSessions\TrainingSessionResource;
use App\Models\TrainingSession;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListTrainingSessions extends ListRecords
{
    protected static string $resource = TrainingSessionResource::class;

    /**
     * @var array<string, int>|null
     */
    private ?array $cachedTabCounts = null;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Create Training Session'),
        ];
    }

    public function getTabs(): array
    {
        $counts = $this->tabCounts();

        return [
            'all' => Tab::make('All Sessions')
                ->badge($counts['all']),
            'upcoming' => Tab::make('Upcoming')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->upcoming()->orderBy('starts_at', 'asc'))
                ->badge($counts['upcoming'])
                ->badgeColor('info'),
            'open' => Tab::make('Open for Registration')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->openForRegistration()->orderBy('starts_at', 'asc'))
                ->badge($counts['open'])
                ->badgeColor('success'),
            'draft' => Tab::make('Drafts')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', SessionStatus::Draft))
                ->badge($counts['draft'])
                ->badgeColor('gray'),
            'completed' => Tab::make('Completed')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', SessionStatus::Completed)->orderBy('starts_at', 'desc'))
                ->badge($counts['completed'])
                ->badgeColor('info'),
            'closed_cancelled' => Tab::make('Closed / Cancelled')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereIn('status', [
                    SessionStatus::Closed,
                    SessionStatus::Cancelled,
                    SessionStatus::Postponed,
                ]))
                ->badge($counts['closed_cancelled'])
                ->badgeColor('warning'),
        ];
    }

    /**
     * Calculate all tab badge counts in a single lightweight aggregate query.
     *
     * @return array{all: int, upcoming: int, open: int, draft: int, completed: int, closed_cancelled: int}
     */
    private function tabCounts(): array
    {
        if ($this->cachedTabCounts !== null) {
            return $this->cachedTabCounts;
        }

        $nowUtc = now()->utc()->toDateTimeString();
        [$occupiedSql, $occupiedBindings] = TrainingSession::occupiedSeatsSubquerySql();

        $row = TrainingSession::query()
            ->selectRaw(
                "COUNT(*) as all_count,
                SUM(CASE WHEN starts_at > ? AND status IN ('scheduled', 'open', 'closed') THEN 1 ELSE 0 END) as upcoming_count,
                SUM(CASE WHEN status IN ('open', 'scheduled') AND starts_at > ? AND registration_deadline > ? AND capacity > {$occupiedSql} THEN 1 ELSE 0 END) as open_count,
                SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) as draft_count,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_count,
                SUM(CASE WHEN status IN ('closed', 'cancelled', 'postponed') THEN 1 ELSE 0 END) as closed_cancelled_count",
                [$nowUtc, $nowUtc, $nowUtc, ...$occupiedBindings]
            )
            ->first();

        return $this->cachedTabCounts = [
            'all' => (int) ($row->all_count ?? 0),
            'upcoming' => (int) ($row->upcoming_count ?? 0),
            'open' => (int) ($row->open_count ?? 0),
            'draft' => (int) ($row->draft_count ?? 0),
            'completed' => (int) ($row->completed_count ?? 0),
            'closed_cancelled' => (int) ($row->closed_cancelled_count ?? 0),
        ];
    }
}
