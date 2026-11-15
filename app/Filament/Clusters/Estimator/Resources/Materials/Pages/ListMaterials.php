<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Estimator\Resources\Materials\Pages;

use App\Filament\Clusters\Estimator\Resources\Materials\MaterialResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMaterials extends ListRecords
{
    protected static string $resource = MaterialResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('New material')];
    }
}
