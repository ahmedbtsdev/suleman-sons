<?php

declare(strict_types=1);

namespace App\Policies;

/** BACKEND-PLAN 5.2: Shield permissions "{Ability}:QualityTier" (track C, M6/M8 integration). */
class QualityTierPolicy extends ShieldPolicy
{
    protected string $subject = 'QualityTier';
}
