<?php

namespace App\Filament\Resources\Trainings\Pages;

use App\Enums\TrainingStatus;
use App\Filament\Resources\Trainings\TrainingResource;
use App\Models\Training;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListTrainings extends ListRecords
{
    protected static string $resource = TrainingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Add Training Programme'),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('All Programmes')
                ->badge(fn (): int => Training::count()),
            'published' => Tab::make('Published')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', TrainingStatus::Published))
                ->badge(fn (): int => Training::where('status', TrainingStatus::Published)->count())
                ->badgeColor('success'),
            'draft' => Tab::make('Drafts')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', TrainingStatus::Draft))
                ->badge(fn (): int => Training::where('status', TrainingStatus::Draft)->count())
                ->badgeColor('warning'),
            'archived' => Tab::make('Archived')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', TrainingStatus::Archived)),
        ];
    }
}
