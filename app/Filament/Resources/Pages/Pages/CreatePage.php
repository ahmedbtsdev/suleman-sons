<?php

declare(strict_types=1);

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Resources\Pages\PageResource;
use Filament\Resources\Pages\CreateRecord;

/** New records start as drafts (6.2). */
class CreatePage extends CreateRecord
{
    protected static string $resource = PageResource::class;
}
