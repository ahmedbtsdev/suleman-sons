<?php

declare(strict_types=1);

namespace App\Filament\Resources\NavigationItems\Pages;

use App\Filament\Resources\NavigationItems\NavigationItemResource;
use Filament\Resources\Pages\CreateRecord;

/** New records start as drafts (6.2). */
class CreateNavigationItem extends CreateRecord
{
    protected static string $resource = NavigationItemResource::class;
}
