<?php

declare(strict_types=1);

namespace App\Policies;

class AssistantQuestionPolicy extends ShieldPolicy
{
    protected string $subject = 'AssistantQuestion';
}
