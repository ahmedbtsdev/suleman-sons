<?php

declare(strict_types=1);

namespace App\Filament\Resources\PageSections\Pages;

use App\Filament\Resources\Pages\EditDraftableRecord;
use App\Filament\Resources\PageSections\PageSectionResource;
use App\Models\PageSection;
use Illuminate\Support\Facades\Validator;

/** @property PageSection $record */
class EditPageSection extends EditDraftableRecord
{
    protected static string $resource = PageSectionResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        /** @var PageSection $record */
        $record = $this->getRecord();
        $en = (array) ($data['content']['en'] ?? []);

        // Server-side validation of the content JSON (SectionType::rules()).
        Validator::make($en, $record->sectionType()::rules())->validate();

        // Only the edited locale object is replaced; other locales stay as they are (6.2).
        $data['content'] = array_merge((array) ($record->withPendingChanges()->content ?? []), ['en' => $en]);

        return $data;
    }

    protected function getHeaderActions(): array
    {
        // No delete for sections.
        return array_values(array_filter(parent::getHeaderActions(), fn ($a) => $a->getName() !== 'delete'));
    }
}
