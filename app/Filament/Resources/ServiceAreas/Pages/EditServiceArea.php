<?php

declare(strict_types=1);

namespace App\Filament\Resources\ServiceAreas\Pages;

use App\Filament\Resources\Pages\EditDraftableRecord;
use App\Filament\Resources\ServiceAreas\ServiceAreaResource;

class EditServiceArea extends EditDraftableRecord
{
    protected static string $resource = ServiceAreaResource::class;
}
