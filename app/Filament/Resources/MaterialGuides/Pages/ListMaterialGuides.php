<?php

declare(strict_types=1);

namespace App\Filament\Resources\MaterialGuides\Pages;

use App\Filament\Resources\MaterialGuides\MaterialGuideResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMaterialGuides extends ListRecords
{
    protected static string $resource = MaterialGuideResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
