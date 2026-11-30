<?php

namespace App\Actions;

use App\Enums\TrainingStatus;
use App\Models\Training;
use App\Support\CopyTrainingMedia;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Throwable;

class DuplicateTraining
{
    public function handle(Training $training): Training
    {
        Gate::authorize('update', $training);
        Gate::authorize('create', Training::class);
        $media = new CopyTrainingMedia;
        try {
            return DB::transaction(function () use ($training, $media): Training {
                $source = Training::query()->lockForUpdate()->findOrFail($training->id);
                $copy = $source->replicate(['public_id', 'slug', 'published_at', 'is_featured']);
                $copy->title = Str::limit($source->title, 248, '').' (copy)';
                $copy->slug = rtrim(substr($source->slug, 0, 222), '-').'-copy-'.strtolower((string) Str::ulid());
                $copy->status = TrainingStatus::Draft;
                $copy->is_featured = false;
                $copy->published_at = null;
                $copy->thumbnail_path = $media->copy('public', $source->thumbnail_path, 'trainings/thumbnails');
                $copy->cover_path = $media->copy('public', $source->cover_path, 'trainings/covers');
                $copy->brochure_path = $media->copy('local', $source->brochure_path, 'trainings/brochures');
                $copy->unsetRelations();
                $copy->save();
                foreach ($source->images()->lockForUpdate()->orderBy('sort_order')->get() as $image) {
                    $path = $media->copy('public', $image->path, 'trainings/gallery');
                    if ($path) {
                        $copy->images()->create(['path' => $path, 'alt_text' => $image->alt_text, 'sort_order' => $image->sort_order]);
                    }
                }

                return $copy;
            });
        } catch (Throwable $exception) {
            $media->rollback();
            throw $exception;
        }
    }
}
