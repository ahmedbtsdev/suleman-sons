<?php

declare(strict_types=1);

namespace App\Policies;

class ServicePolicy extends ShieldPolicy
{
    protected string $subject = 'Service';
}
