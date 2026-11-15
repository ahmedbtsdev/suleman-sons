<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Estimator\Resources\Addons\Pages;

use App\Filament\Clusters\Estimator\Resources\Addons\AddonResource;
use App\Filament\Clusters\Estimator\Support\EstimatorForm;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageAddons extends ManageRecords
{
    protected static string $resource = AddonResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('New add-on')->after(fn () => EstimatorForm::changed()),
        ];
    }
}
