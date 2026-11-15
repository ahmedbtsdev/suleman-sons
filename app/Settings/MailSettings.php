<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/** BACKEND-PLAN 9.1 / 9.2 runtime SMTP. The password is stored encrypted. */
class MailSettings extends Settings
{
    public bool $use_admin_settings;

    public string $mailer;

    public ?string $host;

    public ?int $port;

    public ?string $encryption;

    public ?string $username;

    public ?string $password;

    public ?string $from_address;

    public ?string $from_name;

    public ?string $reply_to;

    public int $timeout;

    public static function group(): string
    {
        return 'mail';
    }

    /** @return list<string> */
    public static function encrypted(): array
    {
        return ['password'];
    }
}
