<?php

declare(strict_types=1);

namespace App\Filament\Resources\Faqs\Pages;

use App\Filament\Resources\Faqs\FaqResource;
use App\Filament\Resources\Pages\EditDraftableRecord;

class EditFaq extends EditDraftableRecord
{
    protected static string $resource = FaqResource::class;
}
