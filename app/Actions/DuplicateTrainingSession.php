<?php

namespace App\Actions;

use App\Enums\SessionStatus;
use App\Models\TrainingSession;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class DuplicateTrainingSession
{
    public function handle(TrainingSession $session): TrainingSession
    {
        Gate::authorize('update', $session->training);
        Gate::authorize('create', TrainingSession::class);

        return DB::transaction(function () use ($session): TrainingSession {
            $source = TrainingSession::query()->lockForUpdate()->findOrFail($session->id);
            $copy = $source->replicate();
            $copy->unsetRelations();
            $copy->status = SessionStatus::Draft;
            $copy->status_note = null;
            $copy->save();

            return $copy;
        });
    }
}
