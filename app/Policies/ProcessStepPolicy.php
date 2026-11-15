<?php

declare(strict_types=1);

namespace App\Policies;

class ProcessStepPolicy extends ShieldPolicy
{
    protected string $subject = 'ProcessStep';
}
