<?php

declare(strict_types=1);

namespace App\Filament\Resources\JourneyChapters\Pages;

use App\Filament\Resources\JourneyChapters\JourneyChapterResource;
use Filament\Resources\Pages\ListRecords;

class ListJourneyChapters extends ListRecords
{
    protected static string $resource = JourneyChapterResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
