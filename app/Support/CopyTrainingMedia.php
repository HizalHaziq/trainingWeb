<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class CopyTrainingMedia
{
    /** @var list<array{disk: string, path: string}> */
    private array $created = [];

    public function copy(string $disk, ?string $path, string $directory): ?string
    {
        $safe = MediaCleanup::isManaged($disk, $path)
            || ($disk === 'public' && is_string($path) && preg_match('~\Ademo/[a-zA-Z0-9_-]+\.(?:jpg|jpeg|png|webp)\z~D', $path));
        if (! $safe || ! Storage::disk($disk)->exists($path)) {
            return null;
        }
        $destination = $directory.'/'.Str::uuid().'.'.strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (! Storage::disk($disk)->copy($path, $destination)) {
            throw new RuntimeException('The programme media could not be copied. Please try again.');
        }
        $this->created[] = ['disk' => $disk, 'path' => $destination];

        return $destination;
    }

    public function rollback(): void
    {
        foreach ($this->created as $file) {
            Storage::disk($file['disk'])->delete($file['path']);
        }
    }
}
