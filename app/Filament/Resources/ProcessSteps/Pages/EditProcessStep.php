<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProcessSteps\Pages;

use App\Filament\Resources\Pages\EditDraftableRecord;
use App\Filament\Resources\ProcessSteps\ProcessStepResource;

class EditProcessStep extends EditDraftableRecord
{
    protected static string $resource = ProcessStepResource::class;
}
