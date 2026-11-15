<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

/**
 * BACKEND-PLAN 5.2 step 4: only a super_admin may create/edit/delete a super_admin,
 * nobody deletes themselves, and the last super_admin can never be deleted or demoted.
 */
class UserPolicy extends ShieldPolicy
{
    protected string $subject = 'User';

    public function update(User $user, mixed $record): bool
    {
        if (! parent::update($user, $record)) {
            return false;
        }

        return ! ($record instanceof User && $record->isSuperAdmin() && ! $user->isSuperAdmin());
    }

    public function delete(User $user, mixed $record): bool
    {
        if (! parent::delete($user, $record) || ! $record instanceof User) {
            return false;
        }

        if ($record->is($user)) {
            return false;
        }

        if ($record->isSuperAdmin()) {
            return $user->isSuperAdmin() && ! self::isLastSuperAdmin($record);
        }

        return true;
    }

    public function forceDelete(User $user, mixed $record): bool
    {
        return parent::forceDelete($user, $record) && $this->delete($user, $record);
    }

    /** Whether $user may give a user the given role (used by invite/edit forms). */
    public function assignRole(User $user, string $role): bool
    {
        if ($role === UserRole::SuperAdmin->value) {
            return $user->isSuperAdmin();
        }

        return $user->checkPermissionTo('Update:User') || $user->checkPermissionTo('invite_user');
    }

    /** Whether the role of $record may be changed away from super_admin. */
    public function demote(User $user, User $record): bool
    {
        return ! ($record->isSuperAdmin() && self::isLastSuperAdmin($record)) && ($user->isSuperAdmin() || ! $record->isSuperAdmin());
    }

    public static function isLastSuperAdmin(User $record): bool
    {
        if (! $record->isSuperAdmin()) {
            return false;
        }

        return User::role(UserRole::SuperAdmin->value)->whereKeyNot($record->getKey())->where('is_active', true)->count() === 0;
    }

    /** @return list<string> */
    public static function assignableRoles(User $user): array
    {
        return array_values(array_filter(
            UserRole::values(),
            fn (string $r): bool => $r !== UserRole::SuperAdmin->value || $user->isSuperAdmin(),
        ));
    }
}
