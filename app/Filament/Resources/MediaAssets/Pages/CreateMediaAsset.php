<?php

declare(strict_types=1);

namespace App\Filament\Resources\MediaAssets\Pages;

use App\Filament\Resources\MediaAssets\MediaAssetResource;
use App\Models\MediaAsset;
use Filament\Resources\Pages\CreateRecord;

class CreateMediaAsset extends CreateRecord
{
    protected static string $resource = MediaAssetResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['uploaded_by'] = auth()->id();

        return $data;
    }

    protected function afterCreate(): void
    {
        /** @var MediaAsset $asset */
        $asset = $this->record;
        $path = $asset->file()?->getPath();

        if ($path !== null && is_file($path) && ($size = @getimagesize($path)) !== false) {
            $asset->forceFill(['width' => $size[0], 'height' => $size[1]])->save();
        }
    }
}
