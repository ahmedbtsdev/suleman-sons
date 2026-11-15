<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

/** Activity log is read-only for everyone (5.2 ActivityLogResource). */
class ActivityPolicy extends ShieldPolicy
{
    protected string $subject = 'Activity';

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, mixed $record): bool
    {
        return false;
    }
}
