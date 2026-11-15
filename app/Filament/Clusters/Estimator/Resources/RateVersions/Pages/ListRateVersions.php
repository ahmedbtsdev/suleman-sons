<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Estimator\Resources\RateVersions\Pages;

use App\Filament\Clusters\Estimator\Resources\RateVersions\RateVersionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListRateVersions extends ListRecords
{
    protected static string $resource = RateVersionResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('New draft version')];
    }
}
