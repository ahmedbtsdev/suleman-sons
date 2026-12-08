@php
    /** @var \App\Cms\HomeViewModel $vm */
    $seo = $vm->seo;
    // M11 (10.1): head tags from SeoResolver (seo_meta → model fields → SeoSettings). Home when no $meta is given.
    $homePage = isset($meta) ? null : \App\Models\Page::home();
    $meta ??= \App\Services\Seo\SeoResolver::for($homePage, app()->getLocale());
    if (! isset($jsonLd)) {
        // M12 (track H): Review / AggregateRating only for publishable reviews the reviews section actually shows (6.12).
        $jsonLd = $homePage !== null ? \App\Services\Seo\JsonLdBuilder::home($vm->services, collect($vm->faqColumns)->flatten(1), $meta, app()->getLocale(), $vm->shownReviews()) : null;
    }
    $favicon = $vm->asset($vm->branding->favicon_asset_id) ?? $vm->logo;
    $heroImage = $vm->asset($vm->c('hero')['hero_image'] ?? null);
    $siteVersion = fn (string $file): string => asset('site/'.$file).'?v='.@filemtime(public_path('site/'.$file));
    // Colour tokens (9.1): only tokens changed in Branding are re-declared, so the default design is byte-for-byte the source CSS.
    $changedTokens = array_diff_assoc((array) $vm->branding->colors, \App\Settings\BrandingSettings::DEFAULT_COLORS);
    $leadSettings = app(\App\Settings\LeadSettings::class);
    $ssConfig = [
        'apiBase' => url('/api/v1'),
        // M7 (13.3): enquiries go to the API (track C). Launch readiness is tracked by the admin checklist (13.4).
        'enquiryEndpoint' => url('/api/v1/enquiries'),
        'whatsapp' => $vm->contact->whatsapp_number_e164 ?? '',
        'email' => $vm->contact->enquiry_inbox ?? '',
        'pricesVisible' => \App\Support\PricesVisibility::visible(),
        'contentVersion' => \App\Services\Content\ContentVersion::current(),
        'honeypot' => 'company_website',
        'captcha' => [
            'provider' => $leadSettings->captcha_provider,
            'siteKey' => match ($leadSettings->captcha_provider) {
                'turnstile' => $leadSettings->turnstile_site_key ?? '',
                'recaptcha_v3' => $leadSettings->recaptcha_site_key ?? '',
                default => '',
            },
        ],
        'locale' => app()->getLocale(),
        'debug' => (bool) config('ss.debug'),
    ];
    // Track J (13.6): only while `site:export` renders (API base of the export, hydrate flag); unchanged otherwise.
    $ssConfig = \App\Services\StaticExport\ExportMode::adjustConfig($ssConfig);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"@if (\App\Services\Seo\Hreflang::isRtl()) dir="rtl"@endif>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<script src="{{ $siteVersion('js/runtime.js') }}"></script>
<title>{{ $meta['title'] }}</title>
<meta name="description" content="{{ $meta['description'] }}">
@if ($meta['robots'])
<meta name="robots" content="{{ $meta['robots'] }}">
@endif
@if ($seo->google_site_verification)
<meta name="google-site-verification" content="{{ $seo->google_site_verification }}">
@endif
@if ($seo->bing_site_verification)
<meta name="msvalidate.01" content="{{ $seo->bing_site_verification }}">
@endif
<meta property="og:type" content="website">
<meta property="og:site_name" content="{{ $vm->general->company_name }}">
<meta property="og:title" content="{{ $meta['og_title'] }}">
<meta property="og:description" content="{{ $meta['og_description'] }}">
<meta property="og:url" content="{{ $meta['canonical'] }}">
@if ($meta['og_image'])
<meta property="og:image" content="{{ $meta['og_image'] }}">
<meta property="og:image:alt" content="{{ $meta['og_image_alt'] }}">
@endif
<meta name="twitter:card" content="{{ $meta['twitter_card'] }}">
<meta name="twitter:title" content="{{ $meta['og_title'] }}">
<meta name="twitter:description" content="{{ $meta['og_description'] }}">
@if ($meta['og_image'])
<meta name="twitter:image" content="{{ $meta['og_image'] }}">
@endif
@if ($favicon)
<link rel="icon" href="{{ $favicon->url() }}">
@endif
<link rel="canonical" href="{{ $meta['canonical'] }}">
@foreach ($meta['alternates'] ?? [] as $alternate)
<link rel="alternate" hreflang="{{ $alternate['hreflang'] }}" href="{{ $alternate['href'] }}">
@endforeach
@if ($jsonLd)
{!! \App\Services\Seo\JsonLdBuilder::script($jsonLd) !!}
@endif
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family={{ $vm->branding->font_family }}:{{ 'wght@'.$vm->branding->font_weights }}&display=swap" rel="stylesheet">
@if ($heroImage && ($preloadHero ?? true))
<link rel="preload" as="image" href="{{ $heroImage->url() }}"@if ($heroImage->webpSrcset()) imagesrcset="{{ $heroImage->webpSrcset() }}" imagesizes="(max-width: 900px) 100vw, 50vw"@endif>
@endif
<link rel="stylesheet" href="{{ $siteVersion('css/site.css') }}">
@if (\App\Services\Seo\Hreflang::isRtl())
<link rel="stylesheet" href="{{ $siteVersion('css/site-rtl.css') }}">
@endif
@if ($changedTokens !== [])
<style>:root{@foreach ($changedTokens as $token => $hex)--{{ $token }}:{{ $hex }};@endforeach}</style>
@endif
@include('site.partials.analytics')
@include('site.partials.cta-styles')
@stack('head')
</head>
<body>
@if (! empty($preview))
<div class="ss-preview-banner" role="status" style="position:fixed;top:0;left:0;right:0;z-index:10000;background:#9B3D2E;color:#fff;font:600 13px/1.2 Jost,Arial,sans-serif;text-align:center;padding:6px 12px;letter-spacing:.04em">Preview: not published</div>
@endif
<a class="rt-skip" href="#main">Skip to content</a>
<svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false"><filter id="ss-logo-ink" color-interpolation-filters="sRGB"><feColorMatrix type="matrix" values="0 0 0 0 0.055 0 0 0 0 0.231 0 0 0 0 0.180 0.361 1.216 0.123 0 -0.45"/></filter><filter id="ss-logo-keep" color-interpolation-filters="sRGB"><feColorMatrix type="matrix" values="1 0 0 0 0 0 1 0 0 0 0 0 1 0 0 0.361 1.216 0.123 0 -0.45"/></filter></svg>
@include('site.partials.topbar')
@include('site.partials.nav')

@include('site.partials.mega')

<div class="rt-bg rt-bg--grid" aria-hidden="true"></div>

@include('site.partials.svg.sprite')

<main id="main">
@yield('main')
</main>

@yield('footer')

@include('site.partials.whatsapp-float')
@include('site.partials.mobile-cta')

<script>window.SS_CONFIG = @json($ssConfig);</script>
<script src="{{ $siteVersion('js/ss-api.js') }}"></script>
<script src="{{ $siteVersion('js/site.js') }}"></script>
@if (\App\Services\StaticExport\ExportMode::hydrate())
<script src="{{ $siteVersion('js/ss-hydrate.js') }}"></script>
@endif
</body>
</html>
