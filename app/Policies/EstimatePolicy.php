<?php

declare(strict_types=1);

namespace App\Policies;

/** BACKEND-PLAN 5.2: Shield permissions "{Ability}:Estimate" (track C, M6/M8 integration). */
class EstimatePolicy extends ShieldPolicy
{
    protected string $subject = 'Estimate';
}
