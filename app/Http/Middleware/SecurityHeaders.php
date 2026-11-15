<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Settings\AnalyticsSettings;
use App\Settings\LeadSettings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * BACKEND-PLAN 15.1 security headers, on every response (web, API, admin).
 *
 * Public pages get the CSP (with 'unsafe-inline': the approved page has inline scripts and styles;
 * nonces are Phase 2) and X-Frame-Options SAMEORIGIN. The Filament panel and Livewire endpoints get
 * X-Frame-Options DENY and no CSP (it would break Livewire/Alpine). HSTS only in production over HTTPS.
 */
class SecurityHeaders
{
    private const ANALYTICS_HOSTS = [
        'ga4' => ['script' => ['https://www.googletagmanager.com'], 'connect' => ['https://*.google-analytics.com', 'https://*.analytics.google.com', 'https://www.googletagmanager.com']],
        'gtm' => ['script' => ['https://www.googletagmanager.com'], 'connect' => ['https://*.google-analytics.com', 'https://*.analytics.google.com', 'https://www.googletagmanager.com'], 'frame' => ['https://www.googletagmanager.com']],
        'meta' => ['script' => ['https://connect.facebook.net'], 'connect' => ['https://www.facebook.com', 'https://connect.facebook.net']],
        'clarity' => ['script' => ['https://www.clarity.ms', 'https://*.clarity.ms'], 'connect' => ['https://*.clarity.ms']],
    ];

    private const CAPTCHA_HOSTS = [
        'turnstile' => ['script' => ['https://challenges.cloudflare.com'], 'connect' => ['https://challenges.cloudflare.com'], 'frame' => ['https://challenges.cloudflare.com']],
        'recaptcha_v3' => ['script' => ['https://www.google.com', 'https://www.gstatic.com'], 'connect' => ['https://www.google.com'], 'frame' => ['https://www.google.com']],
    ];

    /** Google Maps embeds (service areas / contact), allowed in frame-src. */
    private const MAPS_HOSTS = ['https://www.google.com', 'https://maps.google.com'];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $admin = self::isAdminRequest($request);
        $headers = $response->headers;

        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('X-Frame-Options', $admin ? 'DENY' : 'SAMEORIGIN');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        if (app()->environment('production') && $request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        if (! $admin && ! $headers->has('Content-Security-Policy')) {
            $headers->set('Content-Security-Policy', self::publicCsp());
        }

        return $response;
    }

    public static function isAdminRequest(Request $request): bool
    {
        $admin = trim((string) config('ss.admin_path', 'admin'), '/');

        return $request->is($admin, $admin.'/*', 'livewire/*', 'livewire-*', 'filament/*');
    }

    public static function publicCsp(): string
    {
        $script = ["'self'", "'unsafe-inline'"];
        $connect = ["'self'"];
        $frame = [];

        $apiOrigin = self::origin((string) config('app.url'));
        if ($apiOrigin !== null) {
            $connect[] = $apiOrigin;
        }

        foreach (self::enabledIntegrations() as $hosts) {
            $script = array_merge($script, $hosts['script'] ?? []);
            $connect = array_merge($connect, $hosts['connect'] ?? []);
            $frame = array_merge($frame, $hosts['frame'] ?? []);
        }
        $frame = array_merge($frame, self::MAPS_HOSTS);

        $directives = [
            'default-src' => ["'self'"],
            'img-src' => ["'self'", 'data:', 'https:'],
            'style-src' => ["'self'", "'unsafe-inline'", 'https://fonts.googleapis.com'],
            'font-src' => ["'self'", 'https://fonts.gstatic.com'],
            'script-src' => $script,
            'connect-src' => $connect,
            'frame-src' => $frame,
            'base-uri' => ["'self'"],
            'form-action' => ["'self'"],
            'object-src' => ["'none'"],
            'frame-ancestors' => ["'self'"],
        ];

        return implode('; ', array_map(
            fn (string $name, array $values): string => $name.' '.implode(' ', array_values(array_unique($values))),
            array_keys($directives),
            $directives,
        ));
    }

    /** @return list<array<string, list<string>>> */
    private static function enabledIntegrations(): array
    {
        $out = [];

        try {
            $analytics = app(AnalyticsSettings::class);
            foreach (['ga4' => $analytics->ga4_measurement_id, 'gtm' => $analytics->gtm_container_id, 'meta' => $analytics->meta_pixel_id, 'clarity' => $analytics->clarity_project_id] as $key => $id) {
                if (filled($id)) {
                    $out[] = self::ANALYTICS_HOSTS[$key];
                }
            }
        } catch (Throwable) {
        }

        try {
            $provider = app(LeadSettings::class)->captcha_provider;
            if (isset(self::CAPTCHA_HOSTS[$provider])) {
                $out[] = self::CAPTCHA_HOSTS[$provider];
            }
        } catch (Throwable) {
        }

        return $out;
    }

    private static function origin(string $url): ?string
    {
        $parts = parse_url($url);
        if (! is_array($parts) || ! isset($parts['scheme'], $parts['host'])) {
            return null;
        }

        return $parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');
    }
}
