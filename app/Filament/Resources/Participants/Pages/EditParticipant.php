<?php

namespace App\Filament\Resources\Participants\Pages;

use App\Filament\Resources\Participants\ParticipantResource;
use App\Models\AuditLog;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditParticipant extends EditRecord
{
    protected static string $resource = ParticipantResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $reason = $data['correction_reason'] ?? 'Staff profile update';
        unset($data['correction_reason']);

        $original = $record->getOriginal();
        $record->update($data);

        AuditLog::create([
            'user_id' => auth()->id(),
            'event' => 'participant.updated',
            'subject_type' => get_class($record),
            'subject_id' => $record->id,
            'metadata' => [
                'reason' => $reason,
                'changed_fields' => array_keys($record->getChanges()),
            ],
        ]);

        return $record;
    }
}
