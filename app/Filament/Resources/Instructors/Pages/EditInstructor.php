<?php

namespace App\Filament\Resources\Instructors\Pages;

use App\Filament\Resources\Instructors\InstructorResource;
use Filament\Resources\Pages\EditRecord;

class EditInstructor extends EditRecord
{
    protected static string $resource = InstructorResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return array_replace($data, [
            'email' => $this->getRecord()->email,
            'phone' => $this->getRecord()->phone,
        ]);
    }
}
