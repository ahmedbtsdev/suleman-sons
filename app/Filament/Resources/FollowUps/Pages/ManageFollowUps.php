<?php

declare(strict_types=1);

namespace App\Filament\Resources\FollowUps\Pages;

use App\Filament\Resources\FollowUps\FollowUpResource;
use App\Models\Lead;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Support\Facades\Auth;

class ManageFollowUps extends ManageRecords
{
    protected static string $resource = FollowUpResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->mutateDataUsing(function (array $data): array {
                $user = Auth::user();
                if ($user instanceof User && Lead::isRowScoped($user)) {
                    $data['assigned_to'] = $user->getKey();
                }
                $data['status'] = 'pending';

                return $data;
            }),
        ];
    }
}
