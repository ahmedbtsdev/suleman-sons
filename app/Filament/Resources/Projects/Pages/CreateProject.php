<?php

declare(strict_types=1);

namespace App\Filament\Resources\Projects\Pages;

use App\Filament\Resources\Projects\ProjectResource;
use Filament\Resources\Pages\CreateRecord;

/** New records start as drafts (6.2). */
class CreateProject extends CreateRecord
{
    protected static string $resource = ProjectResource::class;
}
