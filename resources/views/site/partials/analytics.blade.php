@php
    /** 9.6: scripts are injected only when an ID is set; with consent_mode=basic they wait for the cookie banner (M14). */
    $analytics = app(\App\Settings\AnalyticsSettings::class);
    $hasAny = filled($analytics->ga4_measurement_id) || filled($analytics->gtm_container_id) || filled($analytics->meta_pixel_id) || filled($analytics->clarity_project_id);
@endphp
@if ($hasAny && $analytics->consent_mode === 'none')
@if ($analytics->ga4_measurement_id)
<script async src="https://www.googletagmanager.com/gtag/js?id={{ urlencode($analytics->ga4_measurement_id) }}"></script>
<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config',@json($analytics->ga4_measurement_id));</script>
@endif
@endif
