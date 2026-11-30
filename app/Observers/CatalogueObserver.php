<?php

namespace App\Observers;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

class CatalogueObserver
{
    public function saved(Model $record): void
    {
        if (auth()->check()) {
            AuditLog::create([
                'user_id' => auth()->id(), 'event' => 'catalogue.'.($record->wasRecentlyCreated ? 'created' : 'updated'),
                'subject_type' => $record::class, 'subject_id' => $record->getKey(),
                'metadata' => ['fields' => array_keys($record->getChanges())],
            ]);
        }
    }

    public function deleted(Model $record): void
    {
        if (auth()->check()) {
            AuditLog::create([
                'user_id' => auth()->id(), 'event' => 'catalogue.deleted',
                'subject_type' => $record::class, 'subject_id' => $record->getKey(),
            ]);
        }
    }
}
