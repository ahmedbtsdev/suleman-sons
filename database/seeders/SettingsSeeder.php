<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Settings\BrandingSettings;
use App\Settings\GeneralSettings;
use App\Settings\SeoSettings;
use Illuminate\Database\Seeder;

/**
 * BACKEND-PLAN 16.3 step 3: company values taken from the HTML plus the colour tokens.
 * Contact, hours, address and social stay empty. Runs after MediaAssetSeeder so the
 * logo/OG ids can be linked.
 */
class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $general = app(GeneralSettings::class);
        $general->company_name = 'Suleman Sons Contractors & Builders';
        $general->short_name = 'Suleman Sons';
        $general->city = 'Gujranwala';
        $general->province = 'Punjab';
        $general->country = 'PK';
        $general->description = 'Suleman Sons Contractors & Builders plan, estimate, build, renovate and complete residential and commercial properties in Gujranwala, Punjab.';
        $general->save();

        $branding = app(BrandingSettings::class);
        $branding->colors = BrandingSettings::DEFAULT_COLORS;
        $branding->font_family = 'Jost';
        $branding->font_weights = '300;400;500;600';

        if ($logo = MediaAssetSeeder::asset('logo.png')) {
            $branding->logo_asset_id = $logo->id;
            $branding->favicon_asset_id = $logo->id;
        }

        if ($og = MediaAssetSeeder::asset('og-share.png')) {
            $branding->og_default_asset_id = $og->id;
            $seo = app(SeoSettings::class);
            $seo->default_og_asset_id = $og->id;
            $seo->save();
        }

        $branding->save();
    }
}
