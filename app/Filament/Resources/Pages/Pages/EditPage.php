<?php

declare(strict_types=1);

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Resources\Pages\EditDraftableRecord;
use App\Filament\Resources\Pages\PageResource;

class EditPage extends EditDraftableRecord
{
    protected static string $resource = PageResource::class;
}
