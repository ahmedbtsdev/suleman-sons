<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/** BACKEND-PLAN 9.5 public maintenance mode. */
class MaintenanceSettings extends Settings
{
    public bool $enabled;

    public string $message;

    /** @var list<string> */
    public array $allowed_ips;

    public int $retry_after_minutes;

    public static function group(): string
    {
        return 'maintenance';
    }
}
