<?php

declare(strict_types=1);

namespace App\Filament\Resources\Faqs\Pages;

use App\Filament\Resources\Faqs\FaqResource;
use Filament\Resources\Pages\CreateRecord;

/** New records start as drafts (6.2). */
class CreateFaq extends CreateRecord
{
    protected static string $resource = FaqResource::class;
}
