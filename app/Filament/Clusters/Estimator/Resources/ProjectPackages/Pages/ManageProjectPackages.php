<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Estimator\Resources\ProjectPackages\Pages;

use App\Filament\Clusters\Estimator\Resources\ProjectPackages\ProjectPackageResource;
use App\Filament\Clusters\Estimator\Support\EstimatorForm;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageProjectPackages extends ManageRecords
{
    protected static string $resource = ProjectPackageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('New package')->after(fn () => EstimatorForm::changed()),
        ];
    }
}
