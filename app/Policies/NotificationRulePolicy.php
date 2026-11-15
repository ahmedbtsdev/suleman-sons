<?php

declare(strict_types=1);

namespace App\Policies;

/** 5.2 "Notification rules": super_admin / admin full, nobody else. */
class NotificationRulePolicy extends ShieldPolicy
{
    protected string $subject = 'NotificationRule';
}
