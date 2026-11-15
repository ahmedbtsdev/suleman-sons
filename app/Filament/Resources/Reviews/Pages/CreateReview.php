<?php

declare(strict_types=1);

namespace App\Filament\Resources\Reviews\Pages;

use App\Enums\ReviewStatus;
use App\Filament\Resources\Reviews\ReviewResource;
use App\Models\Review;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

/** Manual review entry (6.12): always created pending; verifying and approving are separate steps. */
class CreateReview extends CreateRecord
{
    protected static string $resource = ReviewResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $evidence = ReviewResource::extractEvidence($data);
        $data['body'] = ['en' => (string) ($data['body'] ?? '')];

        $review = new Review($data);
        $review->forceFill(['status' => ReviewStatus::Pending])->save();
        ReviewResource::attachEvidence($review, $evidence);

        return $review;
    }
}
