<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\User;

/** 5.2 step 4: a sales user sees and edits only their own follow-ups. */
class FollowUpPolicy extends ShieldPolicy
{
    protected string $subject = 'FollowUp';

    public function view(User $user, mixed $record): bool
    {
        return parent::view($user, $record) && $this->owns($user, $record);
    }

    public function update(User $user, mixed $record): bool
    {
        return parent::update($user, $record) && $this->owns($user, $record);
    }

    public function delete(User $user, mixed $record): bool
    {
        return parent::delete($user, $record) && $this->owns($user, $record);
    }

    private function owns(User $user, mixed $record): bool
    {
        if (! $record instanceof FollowUp || ! Lead::isRowScoped($user)) {
            return true;
        }

        return (int) $record->assigned_to === (int) $user->getKey();
    }
}
