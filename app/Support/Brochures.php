<?php

namespace App\Support;

use App\Filament\Forms\SafeImageUpload;
use App\Rules\SafePdf;
use Filament\Forms\Components\FileUpload;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Brochures
{
    public static function field(): FileUpload
    {
        return SafeImageUpload::make('brochure_path')->label('PDF brochure')->disk('local')->directory('trainings/brochures')
            ->visibility('private')->acceptedFileTypes(['application/pdf'])->maxSize(5120)->rules([new SafePdf])
            ->getUploadedFileNameForStorageUsing(fn (): string => Str::uuid().'.pdf')->preventFilePathTampering()
            ->helperText('Static, unencrypted PDF only. Maximum 5 MB / 100 pages. Forms, scripts, attachments and compressed object streams are not accepted. Export a standard PDF if validation fails.');
    }

    public static function exists(?string $path): bool
    {
        return MediaCleanup::isManaged('local', $path) && Storage::disk('local')->exists($path);
    }
}
