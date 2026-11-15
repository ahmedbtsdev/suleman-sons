<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/** BACKEND-PLAN 9.1 social profile URLs (all null until the client provides them). */
class SocialSettings extends Settings
{
    public ?string $facebook;

    public ?string $instagram;

    public ?string $youtube;

    public ?string $tiktok;

    public ?string $linkedin;

    public ?string $x;

    public static function group(): string
    {
        return 'social';
    }
}
