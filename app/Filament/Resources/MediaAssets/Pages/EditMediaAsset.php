<?php

declare(strict_types=1);

namespace App\Filament\Resources\MediaAssets\Pages;

use App\Filament\Resources\MediaAssets\MediaAssetResource;
use App\Filament\Support\TranslatableFormData;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditMediaAsset extends EditRecord
{
    protected static string $resource = MediaAssetResource::class;

    protected function getHeaderActions(): array
    {
        return [MediaAssetResource::guardedDelete(DeleteAction::make())];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return TranslatableFormData::forLocale($this->getRecord(), $data);
    }
}
