<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/** BACKEND-PLAN 9.1 SEO defaults. allow_indexing stays false until launch. */
class SeoSettings extends Settings
{
    public string $title_template;

    public string $default_meta_title;

    public string $default_meta_description;

    public ?int $default_og_asset_id;

    public string $robots_txt;

    public bool $allow_indexing;

    public ?string $google_site_verification;

    public ?string $bing_site_verification;

    public string $organization_schema_type;

    public bool $hreflang_enabled;

    public string $x_default_locale;

    /** @var list<string> */
    public array $sitemap_extra_urls;

    public static function group(): string
    {
        return 'seo';
    }
}
