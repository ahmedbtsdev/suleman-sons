<?php

declare(strict_types=1);

namespace App\Policies;

class ServiceAreaPolicy extends ShieldPolicy
{
    protected string $subject = 'ServiceArea';
}
