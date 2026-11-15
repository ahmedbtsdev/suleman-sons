<?php

declare(strict_types=1);

namespace App\Filament\Resources\Commitments\Pages;

use App\Filament\Resources\Commitments\CommitmentResource;
use Filament\Resources\Pages\CreateRecord;

/** New records start as drafts (6.2). */
class CreateCommitment extends CreateRecord
{
    protected static string $resource = CommitmentResource::class;
}
