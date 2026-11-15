<?php

declare(strict_types=1);

namespace App\Policies;

class FaqPolicy extends ShieldPolicy
{
    protected string $subject = 'Faq';
}
