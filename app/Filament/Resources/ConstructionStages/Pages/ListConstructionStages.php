<?php

declare(strict_types=1);

namespace App\Filament\Resources\ConstructionStages\Pages;

use App\Filament\Resources\ConstructionStages\ConstructionStageResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListConstructionStages extends ListRecords
{
    protected static string $resource = ConstructionStageResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
