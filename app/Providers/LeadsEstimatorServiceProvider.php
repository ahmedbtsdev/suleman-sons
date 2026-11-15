<?php

declare(strict_types=1);

namespace App\Providers;

use App\Estimator\Contracts\EstimatorConfig;
use App\Estimator\EstimatorSettingsConfig;
use App\Http\Middleware\Api\ApiCacheHeaders;
use App\Http\Middleware\Api\ApiMaintenance;
use App\Http\Middleware\Api\ContentVersionHeader;
use App\Http\Middleware\Api\ForceJson;
use App\Services\Spam\IpHasher;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

/**
 * Track C wiring (estimator integration, public API, leads): container bindings, API rate limiters
 * (12.4) and API middleware aliases. Registered in bootstrap/providers.php.
 */
class LeadsEstimatorServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // M6 integration TODO 1: the engine reads the admin EstimatorSettings through this adapter.
        $this->app->bind(EstimatorConfig::class, EstimatorSettingsConfig::class);
    }

    public function boot(): void
    {
        /** @var Router $router */
        $router = $this->app->make('router');
        $router->aliasMiddleware('api.json', ForceJson::class);
        $router->aliasMiddleware('api.maintenance', ApiMaintenance::class);
        $router->aliasMiddleware('api.version', ContentVersionHeader::class);
        $router->aliasMiddleware('api.cache', ApiCacheHeaders::class);

        $this->rateLimiters();
    }

    /** 12.4. 429 bodies follow 12.1: {"message":"Too many requests","retry_after":N}. */
    private function rateLimiters(): void
    {
        $key = fn (Request $request): string => (string) IpHasher::hash((string) $request->ip());
        $tooMany = fn (Request $request, array $headers) => response()->json([
            'message' => 'Too many requests',
            'retry_after' => (int) ($headers['Retry-After'] ?? 60),
        ], 429, $headers);

        RateLimiter::for('api-read', fn (Request $request) => Limit::perMinute(120)->by('read:'.$key($request))->response($tooMany));

        RateLimiter::for('calculate', fn (Request $request) => Limit::perMinute(30)->by('calc:'.$key($request))->response($tooMany));

        RateLimiter::for('enquiry', fn (Request $request) => [
            Limit::perMinute(5)->by('enq-min:'.$key($request))->response($tooMany),
            Limit::perDay(30)->by('enq-day:'.$key($request))->response($tooMany),
        ]);

        // Excess tracking beacons are dropped silently with 204.
        RateLimiter::for('track', fn (Request $request) => Limit::perMinute(60)->by('track:'.$key($request))
            ->response(fn () => response()->noContent()));
    }
}
