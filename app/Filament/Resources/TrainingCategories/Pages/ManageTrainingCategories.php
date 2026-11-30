<?php

namespace App\Filament\Resources\TrainingCategories\Pages;

use App\Filament\Resources\TrainingCategories\TrainingCategoryResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageTrainingCategories extends ManageRecords
{
    protected static string $resource = TrainingCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
