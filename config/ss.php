<?php

declare(strict_types=1);

// App-specific configuration (BACKEND-PLAN 3.5).
return [
    'version' => '1.0.0',
    'debug' => (bool) env('SS_DEBUG', false),
    'public_site_url' => env('PUBLIC_SITE_URL', env('APP_URL')),
    'admin_path' => env('ADMIN_PATH', 'admin'),
    // 5.3: admin MFA. Keep true in production; false skips MFA at login (local development only).
    'mfa_required' => (bool) env('MFA_REQUIRED', true),
    'ip_hash_key' => env('IP_HASH_KEY'),
    'schedule_runs_queue' => (bool) env('SCHEDULE_RUNS_QUEUE', false),
    // 10.5: generated sitemap (RebuildSitemap). Tests write to storage/framework/testing, never to public/.
    'sitemap_path' => env('APP_ENV') === 'testing' ? storage_path('framework/testing/sitemap.xml') : public_path('sitemap.xml'),
    'estimator' => [
        'engine_version' => '1.0.0',
    ],
    'leads' => [
        'reference_prefix' => 'SS-L',
        // Lead attachments (8.4): never web-accessible; downloads go through LeadAttachmentController.
        'private_disk' => env('PRIVATE_DISK', 'local'),
        // 12.4: per normalized phone, checked inside CreateLeadFromSubmission.
        'per_phone_per_hour' => 3,
    ],
    'estimates' => ['reference_prefix' => 'SS-E'],
    'quotations' => ['reference_prefix' => 'SS-Q'],
    'uploads' => [
        'enquiry_max_kb' => 10240,
        'enquiry_mimes' => 'pdf,jpg,jpeg,png',
    ],
    'seed' => [
        'super_admin_email' => env('SEED_SUPER_ADMIN_EMAIL'),
        'super_admin_name' => env('SEED_SUPER_ADMIN_NAME', 'Super Admin'),
        'super_admin_password' => env('SEED_SUPER_ADMIN_PASSWORD'),
    ],
    // Track J (Phase 2), 13.6: `php artisan site:export`. Empty base_url = PUBLIC_SITE_URL, empty api_base = APP_URL/api/v1.
    'static_export' => [
        'path' => env('STATIC_EXPORT_PATH') ?: storage_path('app/static-export'),
        'zip_path' => storage_path('app/static-export.zip'),
        'base_url' => env('STATIC_EXPORT_BASE_URL'),
        'api_base' => env('STATIC_EXPORT_API_BASE'),
        'hydrate' => (bool) env('STATIC_EXPORT_HYDRATE', true),
        'hydrate_timeout_ms' => 5000,
        // 15.5: nightly warm-standby copy at 03:45 (off by default).
        'nightly' => (bool) env('STATIC_EXPORT_NIGHTLY', false),
    ],
    // 8.9: fallback when LeadSettings.retention_months_lost is empty (null = keep lost/spam leads).
    'retention' => [
        'lost_months' => env('LEAD_RETENTION_MONTHS_LOST') !== null && env('LEAD_RETENTION_MONTHS_LOST') !== '' ? (int) env('LEAD_RETENTION_MONTHS_LOST') : null,
    ],
];
