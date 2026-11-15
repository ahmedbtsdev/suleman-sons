<?php

declare(strict_types=1);

namespace App\Policies;

class MaterialGuidePolicy extends ShieldPolicy
{
    protected string $subject = 'MaterialGuide';
}
