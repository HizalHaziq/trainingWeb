<?php

namespace App\Filament\Resources\Trainings\Pages;

use App\Filament\Resources\Trainings\TrainingResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;

class EditTraining extends EditRecord
{
    protected static string $resource = TrainingResource::class;

    protected function getHeaderActions(): array
    {
        return [TrainingResource::duplicateAction(), Action::make('preview')->label('Preview programme')->icon('heroicon-o-arrow-top-right-on-square')
            ->url(fn (): string => route('trainings.preview', $this->getRecord()))->openUrlInNewTab()];
    }
}
