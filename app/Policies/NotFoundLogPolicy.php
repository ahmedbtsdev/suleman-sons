<?php

declare(strict_types=1);

namespace App\Policies;

class NotFoundLogPolicy extends ShieldPolicy
{
    protected string $subject = 'NotFoundLog';
}
