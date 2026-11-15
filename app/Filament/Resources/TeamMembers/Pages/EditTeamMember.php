<?php

declare(strict_types=1);

namespace App\Filament\Resources\TeamMembers\Pages;

use App\Filament\Resources\Pages\EditDraftableRecord;
use App\Filament\Resources\TeamMembers\TeamMemberResource;

class EditTeamMember extends EditDraftableRecord
{
    protected static string $resource = TeamMemberResource::class;
}
