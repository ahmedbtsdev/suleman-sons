<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

/** Home sections cannot be created or deleted in the UI, only edited, hidden and reordered (6.3). */
class PageSectionPolicy extends ShieldPolicy
{
    protected string $subject = 'PageSection';

    public function create(User $user): bool
    {
        return false;
    }

    public function delete(User $user, mixed $record): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function forceDelete(User $user, mixed $record): bool
    {
        return false;
    }
}
