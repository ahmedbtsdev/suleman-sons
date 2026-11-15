<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use App\Policies\UserPolicy;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;

/** @property User $record */
class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var User $record */
        $role = $data['role'] ?? null;
        unset($data['role']);

        if ($record->isSuperAdmin() && UserPolicy::isLastSuperAdmin($record)) {
            $data['is_active'] = true;
        }

        $record->update($data);

        if ($role !== null && $role !== $record->roles->first()?->name) {
            $actor = auth()->user();

            if (! $actor->can('assignRole', [User::class, $role]) || ! $actor->can('demote', [User::class, $record])) {
                throw new AuthorizationException('You may not give this role.');
            }

            $record->syncRoles([$role]);
        }

        return $record;
    }
}
