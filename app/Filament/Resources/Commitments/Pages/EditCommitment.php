<?php

declare(strict_types=1);

namespace App\Filament\Resources\Commitments\Pages;

use App\Filament\Resources\Commitments\CommitmentResource;
use App\Filament\Resources\Pages\EditDraftableRecord;

class EditCommitment extends EditDraftableRecord
{
    protected static string $resource = CommitmentResource::class;
}
