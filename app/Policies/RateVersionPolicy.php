<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

/**
 * BACKEND-PLAN 5.2: Shield permissions "{Ability}:RateVersion" plus the custom permissions
 * publish_rate_version (Activate) and verify_rate_version (Mark client-verified).
 */
class RateVersionPolicy extends ShieldPolicy
{
    protected string $subject = 'RateVersion';

    public function activate(User $user, mixed $record = null): bool
    {
        return $user->checkPermissionTo('publish_rate_version');
    }

    public function verify(User $user, mixed $record = null): bool
    {
        return $user->checkPermissionTo('verify_rate_version');
    }
}
