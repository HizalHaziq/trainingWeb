<?php

namespace App\Observers;

use App\Support\MediaCleanup;
use Illuminate\Database\Eloquent\Model;

class MediaLifecycleObserver
{
    public function __construct(private MediaCleanup $cleanup) {}

    public function updated(Model $record): void
    {
        foreach (MediaCleanup::fields()[$record::class] ?? [] as $field => $disk) {
            if ($record->wasChanged($field)) {
                $this->cleanup->schedule($disk, $record->getRawOriginal($field));
            }
        }
    }

    public function deleted(Model $record): void
    {
        if (method_exists($record, 'isForceDeleting') && ! $record->isForceDeleting()) {
            return;
        }
        foreach (MediaCleanup::fields()[$record::class] ?? [] as $field => $disk) {
            $this->cleanup->schedule($disk, $record->getAttribute($field));
        }
    }
}
