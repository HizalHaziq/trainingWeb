<?php

namespace App\Filament\Resources\TrainingSessions\Pages;

use App\Actions\UpdateTrainingSessionSchedule;
use App\Filament\Resources\TrainingSessions\TrainingSessionResource;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditTrainingSession extends EditRecord
{
    protected static string $resource = TrainingSessionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make()->label('View Session'),
        ];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $updated = app(UpdateTrainingSessionSchedule::class)->handle($record, $data, auth()->user());
        $record->refresh();

        return $updated;
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['status_note'] = $this->record->status_note;

        return $data;
    }
}
