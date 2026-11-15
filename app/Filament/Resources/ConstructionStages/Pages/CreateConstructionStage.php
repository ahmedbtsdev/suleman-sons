<?php

declare(strict_types=1);

namespace App\Filament\Resources\ConstructionStages\Pages;

use App\Filament\Resources\ConstructionStages\ConstructionStageResource;
use Filament\Resources\Pages\CreateRecord;

/** New records start as drafts (6.2). */
class CreateConstructionStage extends CreateRecord
{
    protected static string $resource = ConstructionStageResource::class;
}
