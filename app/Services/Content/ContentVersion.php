<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Settings\SystemSettings;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Public content version (12.3): bumped on every publish and on public settings saves.
 * Caches key on it, so a bump invalidates the home view model and API caches.
 */
final class ContentVersion
{
    public const CACHE_KEY = 'ss:content_version';

    public static function current(): int
    {
        return (int) Cache::rememberForever(self::CACHE_KEY, function (): int {
            try {
                return app(SystemSettings::class)->content_version;
            } catch (Throwable) {
                return 1;
            }
        });
    }

    public static function bump(): int
    {
        try {
            $settings = app(SystemSettings::class);
            $settings->content_version = $settings->content_version + 1;
            $settings->save();
            $version = $settings->content_version;
        } catch (Throwable) {
            $version = self::current() + 1;
        }

        Cache::forever(self::CACHE_KEY, $version);

        return $version;
    }
}
