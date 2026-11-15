<?php

declare(strict_types=1);

namespace App\Filament\Resources\Services\Pages;

use App\Filament\Resources\Pages\EditDraftableRecord;
use App\Filament\Resources\Services\ServiceResource;

class EditService extends EditDraftableRecord
{
    protected static string $resource = ServiceResource::class;
}
