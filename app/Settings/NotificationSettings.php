<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/** BACKEND-PLAN 9.1 notifications. */
class NotificationSettings extends Settings
{
    /** @var list<string> */
    public array $extra_lead_emails;

    public bool $daily_digest_enabled;

    public string $daily_digest_time;

    /** @var list<string> */
    public array $digest_recipients_roles;

    public bool $notify_customer_on_enquiry;

    public static function group(): string
    {
        return 'notifications';
    }
}
