<?php

declare(strict_types=1);

namespace App\Policies;

class CommitmentPolicy extends ShieldPolicy
{
    protected string $subject = 'Commitment';
}
