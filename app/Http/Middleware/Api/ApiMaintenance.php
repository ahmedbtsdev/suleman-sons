<?php

declare(strict_types=1);

namespace App\Http\Middleware\Api;

use App\Settings\MaintenanceSettings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * 9.5: while MaintenanceSettings.enabled, API content endpoints answer
 * 503 {"maintenance":true,"message":…} with Retry-After. Applied only to content routes; enquiries,
 * callbacks and tracking never get it, so leads are never lost. Allowed IPs bypass it.
 */
final class ApiMaintenance
{
    public function handle(Request $request, Closure $next): Response
    {
        try {
            $settings = app(MaintenanceSettings::class);
            $enabled = $settings->enabled;
        } catch (Throwable) {
            return $next($request);
        }

        if (! $enabled || in_array((string) $request->ip(), $settings->allowed_ips, true)) {
            return $next($request);
        }

        return response()->json([
            'maintenance' => true,
            'message' => $settings->message,
        ], 503, ['Retry-After' => (string) max(1, $settings->retry_after_minutes * 60)]);
    }
}
