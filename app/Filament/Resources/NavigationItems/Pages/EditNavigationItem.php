<?php

declare(strict_types=1);

namespace App\Filament\Resources\NavigationItems\Pages;

use App\Filament\Resources\NavigationItems\NavigationItemResource;
use App\Filament\Resources\Pages\EditDraftableRecord;

class EditNavigationItem extends EditDraftableRecord
{
    protected static string $resource = NavigationItemResource::class;
}
