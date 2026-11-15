<?php

declare(strict_types=1);

namespace App\Policies;

/** BACKEND-PLAN 5.2: Shield permissions "{Ability}:TrackingEvent" (track C, M6/M8 integration). */
class TrackingEventPolicy extends ShieldPolicy
{
    protected string $subject = 'TrackingEvent';
}
