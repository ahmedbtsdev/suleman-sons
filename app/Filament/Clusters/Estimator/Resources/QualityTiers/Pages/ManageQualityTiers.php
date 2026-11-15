<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Estimator\Resources\QualityTiers\Pages;

use App\Filament\Clusters\Estimator\Resources\QualityTiers\QualityTierResource;
use App\Filament\Clusters\Estimator\Support\EstimatorForm;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageQualityTiers extends ManageRecords
{
    protected static string $resource = QualityTierResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('New tier')->after(fn () => EstimatorForm::changed()),
        ];
    }
}
