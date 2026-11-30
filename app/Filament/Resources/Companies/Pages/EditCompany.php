<?php

namespace App\Filament\Resources\Companies\Pages;

use App\Filament\Resources\Companies\CompanyResource;
use App\Models\Company;
use Filament\Resources\Pages\EditRecord;

class EditCompany extends EditRecord
{
    protected static string $resource = CompanyResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        if (! auth()->user()->can('payments.view')) {
            unset($data['billing_email'], $data['billing_address']);
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (! auth()->user()->can('payments.view')) {
            unset($data['billing_email'], $data['billing_address']);
        }

        return $data;
    }

    protected function getHeaderActions(): array
    {
        if (! Company::supportsExtendedVerificationSchema()) {
            return [];
        }

        return CompanyResource::buildVerificationActions();
    }
}
