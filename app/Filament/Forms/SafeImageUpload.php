<?php

namespace App\Filament\Forms;

use Closure;
use Filament\Forms\Components\FileUpload;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class SafeImageUpload extends FileUpload
{
    public function saveUploadedFile(TemporaryUploadedFile $file): ?string
    {
        $path = parent::saveUploadedFile($file);
        if ($path !== null) {
            /** Repeater relationship saves rebuild child fields and validate their stored state again. */
            $paths = request()->attributes->get('catalogue_stored_uploads', []);
            $paths[$this->getDiskName().':'.$this->getStatePath().':'.$path] = true;
            request()->attributes->set('catalogue_stored_uploads', $paths);
        }

        return $path;
    }

    public function isFilePathAuthorized(string $file, ?array $originalPaths = null): bool
    {
        $paths = request()->attributes->get('catalogue_stored_uploads', []);

        return isset($paths[$this->getDiskName().':'.$this->getStatePath().':'.$file]) || parent::isFilePathAuthorized($file, $originalPaths);
    }

    public function getValidationRules(): array
    {
        return [
            'bail', 'array',
            function (string $attribute, mixed $value, Closure $fail): void {
                foreach ($value as $file) {
                    if (! is_string($file) && ! $file instanceof TemporaryUploadedFile) {
                        $fail('The upload has an invalid format. Please choose the file again.');

                        return;
                    }
                }
            },
            ...parent::getValidationRules(),
        ];
    }
}
