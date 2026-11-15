<?php

declare(strict_types=1);

namespace App\Policies;

class ConstructionStagePolicy extends ShieldPolicy
{
    protected string $subject = 'ConstructionStage';
}
