<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Support\Permissions;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Base policy: every ability maps to a Shield-format permission "{Ability}:{Subject}".
 * Subclasses set $subject (model basename) and add row-level rules on top.
 */
abstract class ShieldPolicy
{
    use HandlesAuthorization;

    protected string $subject = '';

    protected function allows(User $user, string $ability): bool
    {
        return $user->checkPermissionTo(Permissions::key($ability, $this->subject));
    }

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'viewAny');
    }

    public function view(User $user, mixed $record): bool
    {
        return $this->allows($user, 'view');
    }

    public function create(User $user): bool
    {
        return $this->allows($user, 'create');
    }

    public function update(User $user, mixed $record): bool
    {
        return $this->allows($user, 'update');
    }

    public function delete(User $user, mixed $record): bool
    {
        return $this->allows($user, 'delete');
    }

    public function deleteAny(User $user): bool
    {
        return $this->allows($user, 'deleteAny');
    }

    public function restore(User $user, mixed $record): bool
    {
        return $this->allows($user, 'restore');
    }

    public function restoreAny(User $user): bool
    {
        return $this->allows($user, 'restoreAny');
    }

    public function forceDelete(User $user, mixed $record): bool
    {
        return $this->allows($user, 'forceDelete');
    }

    public function forceDeleteAny(User $user): bool
    {
        return $this->allows($user, 'forceDeleteAny');
    }

    public function replicate(User $user, mixed $record): bool
    {
        return $this->allows($user, 'replicate');
    }

    public function reorder(User $user): bool
    {
        return $this->allows($user, 'reorder');
    }
}
