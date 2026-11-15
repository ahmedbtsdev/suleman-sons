<?php

declare(strict_types=1);

namespace App\Filament\Resources\Projects\Pages;

use App\Filament\Resources\Pages\EditDraftableRecord;
use App\Filament\Resources\Projects\ProjectResource;

class EditProject extends EditDraftableRecord
{
    protected static string $resource = ProjectResource::class;
}
