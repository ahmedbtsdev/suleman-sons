<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProcessSteps\Pages;

use App\Filament\Resources\ProcessSteps\ProcessStepResource;
use Filament\Resources\Pages\CreateRecord;

/** New records start as drafts (6.2). */
class CreateProcessStep extends CreateRecord
{
    protected static string $resource = ProcessStepResource::class;
}
