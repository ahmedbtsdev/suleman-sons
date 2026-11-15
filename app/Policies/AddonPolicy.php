<?php

declare(strict_types=1);

namespace App\Policies;

/** BACKEND-PLAN 5.2: Shield permissions "{Ability}:Addon" (track C, M6/M8 integration). */
class AddonPolicy extends ShieldPolicy
{
    protected string $subject = 'Addon';
}
