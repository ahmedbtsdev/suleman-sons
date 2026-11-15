<?php

declare(strict_types=1);

namespace App\Filament\Resources\Reviews\Pages;

use App\Enums\ReviewStatus;
use App\Filament\Resources\Reviews\ReviewActions;
use App\Filament\Resources\Reviews\ReviewResource;
use App\Models\Review;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

/**
 * Edit a review. Changing the text, name or evidence of an approved review sends it back to pending
 * (it must be verified and approved again), so a published review never changes unchecked.
 */
class EditReview extends EditRecord
{
    protected static string $resource = ReviewResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ReviewActions::verify(),
            ReviewActions::approve(),
            ReviewActions::reject(),
            ReviewActions::hide(),
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var Review $record */
        $record = $this->getRecord();
        $data['body'] = $record->text('en');

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Review $record */
        $evidence = ReviewResource::extractEvidence($data);
        $record->fill($data);
        $record->setTranslation('body', 'en', (string) ($data['body'] ?? ''));

        if ($record->status === ReviewStatus::Approved && ($record->isDirty(['display_name', 'city', 'rating', 'body', 'source_url', 'lead_id', 'consent_given']) || $evidence !== null)) {
            $record->forceFill(['status' => ReviewStatus::Pending, 'approved_by' => null, 'approved_at' => null, 'verified_by' => null, 'verified_at' => null]);
        }

        $record->save();
        ReviewResource::attachEvidence($record, $evidence);

        return $record;
    }
}
