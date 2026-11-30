<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

class SafeRasterImage implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! $value->isValid()) {
            $fail('Upload a valid JPG, PNG or WebP image.');

            return;
        }

        $allowed = ['image/jpeg' => ['jpg', 'jpeg'], 'image/png' => ['png'], 'image/webp' => ['webp']];
        $mime = $value->getMimeType();
        $dimensions = @getimagesize($value->getRealPath());

        if (! isset($allowed[$mime]) || ! in_array(strtolower($value->getClientOriginalExtension()), $allowed[$mime], true)
            || ! $dimensions || ($dimensions['mime'] ?? null) !== $mime
            || $dimensions[0] < 1 || $dimensions[1] < 1
            || $dimensions[0] > 6000 || $dimensions[1] > 6000
            || $dimensions[0] * $dimensions[1] > 20000000 || $value->getSize() > 5 * 1024 * 1024) {
            $fail('Use a genuine JPG, PNG or WebP image up to 5 MB and 20 megapixels (maximum 6000 pixels per side).');
        }
    }
}
