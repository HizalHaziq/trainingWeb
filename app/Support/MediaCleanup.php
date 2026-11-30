<?php

namespace App\Support;

use App\Models\Banner;
use App\Models\Instructor;
use App\Models\MediaCleanupCandidate;
use App\Models\Training;
use App\Models\TrainingCategory;
use App\Models\TrainingImage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class MediaCleanup
{
    /** @return array<class-string, array<string, string>> */
    public static function fields(): array
    {
        return [
            Training::class => ['thumbnail_path' => 'public', 'cover_path' => 'public', 'brochure_path' => 'local'],
            TrainingImage::class => ['path' => 'public'],
            Banner::class => ['image_path' => 'public'],
            Instructor::class => ['photo_path' => 'public'],
            TrainingCategory::class => ['image_path' => 'public'],
        ];
    }

    public static function isManaged(string $disk, ?string $path): bool
    {
        $name = '(?:[a-zA-Z0-9]{40}|[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12})';

        return is_string($path) && match ($disk) {
            'public' => (bool) preg_match('~\A(?:trainings/(?:thumbnails|covers|gallery)|banners|instructors/photos)/'.$name.'\.(?:jpg|jpeg|png|webp)\z~D', $path),
            'local' => (bool) preg_match('~\Atrainings/brochures/'.$name.'\.pdf\z~D', $path),
            default => false,
        };
    }

    public function schedule(string $disk, ?string $path): void
    {
        if (! self::isManaged($disk, $path)) {
            return;
        }
        $candidate = MediaCleanupCandidate::firstOrCreate(['disk' => $disk, 'path' => $path]);
        DB::afterCommit(fn () => $this->process($candidate->id));
    }

    public function referenced(string $disk, string $path): bool
    {
        foreach (self::fields() as $class => $fields) {
            foreach ($fields as $field => $fieldDisk) {
                if ($fieldDisk !== $disk) {
                    continue;
                }
                $query = $class === Training::class ? Training::withTrashed() : $class::query();
                if ($query->where($field, $path)->exists()) {
                    return true;
                }
            }
        }

        return false;
    }

    public function process(int $id): void
    {
        $candidate = MediaCleanupCandidate::find($id);
        if (! $candidate) {
            return;
        }
        try {
            Cache::lock('media-cleanup:'.hash('sha256', $candidate->disk.':'.$candidate->path), 30)->block(3, function () use ($candidate): void {
                if (! self::isManaged($candidate->disk, $candidate->path) || $this->referenced($candidate->disk, $candidate->path)) {
                    $candidate->delete();

                    return;
                }
                $disk = Storage::disk($candidate->disk);
                if ($disk->exists($candidate->path) && ! $disk->delete($candidate->path)) {
                    throw new \RuntimeException('Storage deletion did not succeed.');
                }
                $candidate->delete();
            });
        } catch (Throwable $exception) {
            $candidate->increment('attempts');
            $candidate->update(['last_error' => $exception::class]);
            Log::warning('Media cleanup will be retried.', ['candidate_id' => $id, 'exception' => $exception::class]);
        }
    }

    public function scanOrphans(): void
    {
        foreach (['public' => ['trainings', 'banners', 'instructors/photos'], 'local' => ['trainings/brochures']] as $disk => $directories) {
            $storage = Storage::disk($disk);
            foreach ($directories as $directory) {
                foreach ($storage->allFiles($directory) as $path) {
                    if (self::isManaged($disk, $path) && $storage->lastModified($path) < now()->subDay()->timestamp && ! $this->referenced($disk, $path)) {
                        $this->schedule($disk, $path);
                    }
                }
            }
        }
    }
}
