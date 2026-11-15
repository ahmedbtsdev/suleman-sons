<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Page;
use App\Models\SeoMeta;
use App\Settings\BrandingSettings;
use App\Settings\SeoSettings;
use Illuminate\Database\Seeder;

/**
 * 16.3 step 12: home meta from the current source tags (10.1 / A.1), allow_indexing stays false.
 * Create-only (like the content seeders): meta edited in the CMS is never overwritten by a re-seed.
 * The title is stored raw ("!" prefix, 10.1) because the source title is already the full title.
 * The OG image alt is the asset's alt, already changed per 10.1 by MediaAssetSeeder.
 */
class SeoSeeder extends Seeder
{
    public const HOME_TITLE = 'Suleman Sons Contractors & Builders · Gujranwala, Punjab';

    public const HOME_DESCRIPTION = 'Suleman Sons Contractors & Builders, Gujranwala, Punjab. Plan, estimate, build, renovate and complete residential and commercial property - from an empty plot to a place you call your own.';

    public function run(): void
    {
        $seo = app(SeoSettings::class);
        $home = Page::home();
        if ($home === null || $home->seoMeta()->exists()) {
            return; // already seeded: never re-close indexing a super admin opened after launch
        }

        if ($seo->allow_indexing) {
            $seo->allow_indexing = false;
            $seo->save();
        }

        $meta = new SeoMeta([
            'locale' => 'en',
            'meta_title' => '!'.self::HOME_TITLE,
            'meta_description' => self::HOME_DESCRIPTION,
            'og_image_asset_id' => $seo->default_og_asset_id ?? app(BrandingSettings::class)->og_default_asset_id,
            'twitter_card' => 'summary_large_image',
            'robots_index' => true,
            'robots_follow' => true,
            'sitemap_include' => true,
            'sitemap_priority' => 1.0,
            'sitemap_changefreq' => 'weekly',
            'breadcrumb_label' => 'Home',
        ]);
        $home->seoMeta()->save($meta);
    }
}
