<?php

declare(strict_types=1);

namespace App\Policies;

class TeamMemberPolicy extends ShieldPolicy
{
    protected string $subject = 'TeamMember';
}
