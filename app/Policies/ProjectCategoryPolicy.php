<?php

declare(strict_types=1);

namespace App\Policies;

class ProjectCategoryPolicy extends ShieldPolicy
{
    protected string $subject = 'ProjectCategory';
}
