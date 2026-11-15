<?php

declare(strict_types=1);

// BACKEND-PLAN 3.5 / 12.5: only needed when the page is served from another origin.
return [
    'paths' => ['api/*'],
    'allowed_methods' => ['GET', 'POST', 'OPTIONS'],
    'allowed_origins' => array_values(array_filter(explode(',', (string) env('CORS_ALLOWED_ORIGINS', '')))),
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['*'],
    'exposed_headers' => ['X-Content-Version', 'ETag'],
    'max_age' => 86400,
    'supports_credentials' => false,
];
