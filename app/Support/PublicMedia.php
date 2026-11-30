<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

class PublicMedia
{
    public static function url(?string $path): string
    {
        if (! $path || ! preg_match('~\A(?:trainings|banners|demo|instructors)/[a-zA-Z0-9/_-]+\.(?:jpe?g|png|webp)\z~D', $path)) {
            return asset('images/training-fallback.svg');
        }

        return Storage::disk('public')->exists($path)
            ? Storage::disk('public')->url($path)
            : asset('images/training-fallback.svg');
    }
}
