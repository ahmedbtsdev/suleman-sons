<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/** BACKEND-PLAN 9.1 branding. `colors` holds only the fixed :root token names (no free-form CSS). */
class BrandingSettings extends Settings
{
    public ?int $logo_asset_id;

    public ?int $logo_light_asset_id;

    public ?int $favicon_asset_id;

    public ?int $apple_touch_icon_asset_id;

    public ?int $og_default_asset_id;

    /** @var array<string, string> token name (without "--") => hex colour */
    public array $colors;

    public string $font_family;

    public string $font_weights;

    public static function group(): string
    {
        return 'branding';
    }

    /** The source CSS tokens, in source order (9.1; re-extracted from the HTML). */
    public const DEFAULT_COLORS = [
        'green' => '#0E3B2E', 'green-hover' => '#145040', 'green-active' => '#0A2F24', 'green-deep' => '#08281F',
        'green-structure' => '#134A3A', 'gold' => '#C9A15B', 'gold-brass' => '#B8914C', 'gold-deep' => '#7A5E2B',
        'gold-light' => '#D8BB82', 'charcoal' => '#252B29', 'paper' => '#F5F6F3', 'paper-warm' => '#EFE9DF',
        'sage' => '#DCE6E0', 'white' => '#FFFFFF', 'concrete' => '#D9DED9', 'concrete-shade' => '#B9C2BD',
        'concrete-dark' => '#9DA9A3', 'brick' => '#B07A5E', 'brick-joint' => '#E4D9CC', 'ink-head' => '#0E3B2E',
        'ink-body' => '#2B3632', 'ink-muted' => '#5B6A64', 'ink-faint' => '#64726C', 'ink-dark-head' => '#FFFFFF',
        'ink-dark-body' => '#EEF2EF', 'error' => '#9B3D2E',
    ];
}
