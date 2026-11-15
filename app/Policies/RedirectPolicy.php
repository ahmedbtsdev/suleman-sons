<?php

declare(strict_types=1);

namespace App\Policies;

class RedirectPolicy extends ShieldPolicy
{
    protected string $subject = 'Redirect';
}
