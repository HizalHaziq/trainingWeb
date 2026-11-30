<?php

namespace App\Support;

use App\Filament\Forms\SafeImageUpload;
use App\Rules\SafeRasterImage;
use Filament\Forms\Components\FileUpload;

class TrainingImages
{
    public static function field(string $name, string $directory): FileUpload
    {
        return SafeImageUpload::make($name)->image()
            ->disk('public')->directory($directory)->visibility('public')
            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
            ->maxSize(5120)->rules([new SafeRasterImage])
            ->preventFilePathTampering()
            ->helperText('JPG, PNG or WebP. Up to 5 MB; recommended 1600 × 900 px.');
    }
}
