<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;
use Spatie\Permission\Models\Role;

/** Shield RoleResource policy: super_admin only (5.2 "Roles"). The super_admin role itself is never deleted. */
class RolePolicy extends ShieldPolicy
{
    protected string $subject = 'Role';

    public function delete(User $user, mixed $record): bool
    {
        if ($record instanceof Role && in_array($record->name, UserRole::values(), true)) {
            return false;
        }

        return parent::delete($user, $record);
    }
}
