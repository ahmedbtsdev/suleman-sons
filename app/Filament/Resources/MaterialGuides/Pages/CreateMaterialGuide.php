<?php

declare(strict_types=1);

namespace App\Filament\Resources\MaterialGuides\Pages;

use App\Filament\Resources\MaterialGuides\MaterialGuideResource;
use Filament\Resources\Pages\CreateRecord;

/** New records start as drafts (6.2). */
class CreateMaterialGuide extends CreateRecord
{
    protected static string $resource = MaterialGuideResource::class;
}
