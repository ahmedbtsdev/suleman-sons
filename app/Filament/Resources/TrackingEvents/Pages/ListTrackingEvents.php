<?php

declare(strict_types=1);

namespace App\Filament\Resources\TrackingEvents\Pages;

use App\Filament\Resources\TrackingEvents\TrackingEventResource;
use Filament\Resources\Pages\ListRecords;

class ListTrackingEvents extends ListRecords
{
    protected static string $resource = TrackingEventResource::class;
}
