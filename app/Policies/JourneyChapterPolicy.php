<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

/** Journey chapters are locked slots (6.7): edit only. */
class JourneyChapterPolicy extends ShieldPolicy
{
    protected string $subject = 'JourneyChapter';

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
}
