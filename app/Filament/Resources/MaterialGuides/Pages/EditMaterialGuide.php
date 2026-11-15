<?php

declare(strict_types=1);

namespace App\Filament\Resources\MaterialGuides\Pages;

use App\Filament\Resources\MaterialGuides\MaterialGuideResource;
use App\Filament\Resources\Pages\EditDraftableRecord;
use App\Models\MaterialGuide;

class EditMaterialGuide extends EditDraftableRecord
{
    protected static string $resource = MaterialGuideResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        /** @var MaterialGuide $record */
        $record = $this->getRecord();
        $current = (array) ($record->withPendingChanges()->comparison ?? []);
        // Keep keys the form does not edit (e.g. plot tool labels); replace only the en object (6.2).
        $en = array_merge((array) ($current['en'] ?? []), (array) ($data['comparison']['en'] ?? []));
        $data['comparison'] = array_merge($current, ['en' => $en]);

        return $data;
    }
}
