<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProjectCategories\Pages;

use App\Filament\Resources\ProjectCategories\ProjectCategoryResource;
use App\Filament\Support\TranslatableFormData;
use Filament\Resources\Pages\EditRecord;

class EditProjectCategory extends EditRecord
{
    protected static string $resource = ProjectCategoryResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return TranslatableFormData::forLocale($this->getRecord(), $data);
    }
}
