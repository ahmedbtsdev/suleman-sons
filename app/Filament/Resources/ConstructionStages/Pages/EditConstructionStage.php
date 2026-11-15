<?php

declare(strict_types=1);

namespace App\Filament\Resources\ConstructionStages\Pages;

use App\Filament\Resources\ConstructionStages\ConstructionStageResource;
use App\Filament\Resources\Pages\EditDraftableRecord;

class EditConstructionStage extends EditDraftableRecord
{
    protected static string $resource = ConstructionStageResource::class;
}
