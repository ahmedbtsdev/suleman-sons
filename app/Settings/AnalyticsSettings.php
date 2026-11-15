<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/** BACKEND-PLAN 9.1 / 9.6 analytics IDs. Scripts are injected only when an ID is set (and after consent). */
class AnalyticsSettings extends Settings
{
    public ?string $ga4_measurement_id;

    public ?string $gtm_container_id;

    public ?string $meta_pixel_id;

    public ?string $clarity_project_id;

    public string $consent_mode;

    public string $cookie_banner_text;

    public static function group(): string
    {
        return 'analytics';
    }
}
