<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Estimator\Resources\PlotPresets\Pages;

use App\Filament\Clusters\Estimator\Resources\PlotPresets\PlotPresetResource;
use App\Filament\Clusters\Estimator\Support\EstimatorForm;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManagePlotPresets extends ManageRecords
{
    protected static string $resource = PlotPresetResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('New preset')->after(fn () => EstimatorForm::changed()),
        ];
    }
}
