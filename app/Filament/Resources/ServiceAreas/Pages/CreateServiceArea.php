<?php

declare(strict_types=1);

namespace App\Filament\Resources\ServiceAreas\Pages;

use App\Filament\Resources\ServiceAreas\ServiceAreaResource;
use Filament\Resources\Pages\CreateRecord;

/** New records start as drafts (6.2). */
class CreateServiceArea extends CreateRecord
{
    protected static string $resource = ServiceAreaResource::class;
}
