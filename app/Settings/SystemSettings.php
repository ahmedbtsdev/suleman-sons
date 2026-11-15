<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/** BACKEND-PLAN 9.1 internal system values (content version for caches, 12.3). */
class SystemSettings extends Settings
{
    public int $content_version;

    public bool $launch_checklist_dismissed;

    public static function group(): string
    {
        return 'system';
    }
}
