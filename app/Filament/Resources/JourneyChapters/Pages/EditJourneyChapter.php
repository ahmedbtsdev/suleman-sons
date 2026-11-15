<?php

declare(strict_types=1);

namespace App\Filament\Resources\JourneyChapters\Pages;

use App\Filament\Resources\JourneyChapters\JourneyChapterResource;
use App\Filament\Resources\Pages\EditDraftableRecord;
use App\Models\JourneyChapter;

class EditJourneyChapter extends EditDraftableRecord
{
    protected static string $resource = JourneyChapterResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        /** @var JourneyChapter $record */
        $record = $this->getRecord();
        // Replace the edited locale object only (6.2).
        $data['extras'] = array_merge((array) ($record->withPendingChanges()->extras ?? []), ['en' => (array) ($data['extras']['en'] ?? [])]);

        return $data;
    }
}
