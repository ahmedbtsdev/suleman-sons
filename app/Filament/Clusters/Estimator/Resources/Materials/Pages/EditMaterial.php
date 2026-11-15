<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Estimator\Resources\Materials\Pages;

use App\Filament\Clusters\Estimator\Resources\Materials\MaterialResource;
use App\Filament\Clusters\Estimator\Resources\Materials\Widgets\MaterialPriceChart;
use App\Models\StageMaterialWeight;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditMaterial extends EditRecord
{
    protected static string $resource = MaterialResource::class;

    /** 7.7: the price-over-time chart under the form (track I, Phase 2). */
    protected function getFooterWidgets(): array
    {
        return [MaterialPriceChart::class];
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->visible(fn (): bool => ! StageMaterialWeight::query()->where('material_id', $this->getRecord()->getKey())->exists()),
        ];
    }
}
