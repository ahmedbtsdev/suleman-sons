<?php

declare(strict_types=1);

namespace App\Providers;

use App\Support\RichTextFields;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

/**
 * BACKEND-PLAN 15.1 / 15.7 (track E): HTTPS only in production, the IP_HASH_KEY boot check, and lazy
 * loading prevention outside production. Security headers: App\Http\Middleware\SecurityHeaders.
 */
class HardeningServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        RichTextFields::register();

        if ($this->app->environment('production')) {
            self::assertProductionSecrets((string) config('ss.ip_hash_key'));
            URL::forceScheme('https');
        } else {
            Model::preventLazyLoading();
        }
    }

    /** The app refuses to boot in production without IP_HASH_KEY (15.1): IPs are stored as HMAC(ip) only. */
    public static function assertProductionSecrets(string $ipHashKey): void
    {
        if (trim($ipHashKey) === '') {
            throw new RuntimeException('IP_HASH_KEY is required in production. Generate one with: php -r "echo bin2hex(random_bytes(32));" and set it in .env.');
        }
    }
}
