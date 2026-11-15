<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Estimator\Resources\EstimateLocations\Pages;

use App\Filament\Clusters\Estimator\Resources\EstimateLocations\EstimateLocationResource;
use App\Filament\Clusters\Estimator\Support\EstimatorForm;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageEstimateLocations extends ManageRecords
{
    protected static string $resource = EstimateLocationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('New location')->after(fn () => EstimatorForm::changed()),
        ];
    }
}
