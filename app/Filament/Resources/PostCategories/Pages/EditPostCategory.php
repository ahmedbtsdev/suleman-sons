<?php

declare(strict_types=1);

namespace App\Filament\Resources\PostCategories\Pages;

use App\Filament\Resources\PostCategories\PostCategoryResource;
use App\Filament\Support\TranslatableFormData;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPostCategory extends EditRecord
{
    protected static string $resource = PostCategoryResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return TranslatableFormData::forLocale($this->getRecord(), $data);
    }

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
