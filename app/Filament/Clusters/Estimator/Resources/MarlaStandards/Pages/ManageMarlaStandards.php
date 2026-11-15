<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Estimator\Resources\MarlaStandards\Pages;

use App\Filament\Clusters\Estimator\Resources\MarlaStandards\MarlaStandardResource;
use App\Filament\Clusters\Estimator\Support\EstimatorForm;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageMarlaStandards extends ManageRecords
{
    protected static string $resource = MarlaStandardResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('New marla standard')->after(fn () => EstimatorForm::changed()),
        ];
    }
}
