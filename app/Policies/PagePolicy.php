<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Page;
use App\Models\User;

/** System pages (home, privacy, terms) cannot be deleted. */
class PagePolicy extends ShieldPolicy
{
    protected string $subject = 'Page';

    public function delete(User $user, mixed $record): bool
    {
        return ! ($record instanceof Page && $record->is_system) && parent::delete($user, $record);
    }

    public function forceDelete(User $user, mixed $record): bool
    {
        return $this->delete($user, $record) && parent::forceDelete($user, $record);
    }
}
