<?php

namespace App\Filament\Resources\Venues\Pages;

use App\Filament\Resources\Venues\VenueResource;
use Filament\Resources\Pages\EditRecord;

class EditVenue extends EditRecord
{
    protected static string $resource = VenueResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return array_replace($data, [
            'contact_name' => $this->getRecord()->contact_name,
            'contact_email' => $this->getRecord()->contact_email,
            'contact_phone' => $this->getRecord()->contact_phone,
        ]);
    }
}
