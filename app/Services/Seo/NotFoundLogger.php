<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Jobs\RecordNotFound;
use App\Models\NotFoundLog;
use App\Models\Redirect;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * 10.4 LogNotFound. Decides which 404s are worth logging (GET web pages only: no API, admin, Livewire
 * or static assets outside /storage, no known bot probes) and upserts not_found_logs: one row per
 * normalized path, hits + 1, last_seen_at / referrer / user agent updated. The table cannot grow
 * without bound: rows are deduplicated per path, new paths stop being added at MAX_ROWS, and
 * seo:purge-not-found removes stale rows (fewer than 3 hits, not seen for 90 days).
 */
final class NotFoundLogger
{
    public const MAX_ROWS = 10000;

    public const PURGE_DAYS = 90;

    public const PURGE_MIN_HITS = 3;

    private const FULL_CACHE_KEY = 'seo:not-found:full';

    /** First path segments that are never public pages. */
    private const SKIP_PREFIXES = ['api', 'livewire', 'filament', 'build', 'up', 'preview'];

    /** Static asset extensions (logged only under /storage, where they are media URLs). */
    private const ASSET_EXTENSIONS = [
        'js', 'mjs', 'css', 'map', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'avif', 'svg', 'ico', 'woff', 'woff2', 'ttf',
        'eot', 'otf', 'mp4', 'webm', 'json', 'txt', 'xml', 'webmanifest',
    ];

    /** Known bot / vulnerability-scanner noise (regular expressions on the normalized, lowercase path). */
    public const BOT_PATTERNS = [
        '#^/wp-(admin|login|content|includes|json|config)#',
        '#/wp-(admin|login|content|includes)(/|\.php|$)#',
        '#xmlrpc\.php$#',
        '#\.php\d?$#',
        '#\.(asp|aspx|jsp|cgi|env|ini|sql|bak|old|swp|log|yml|yaml|git|svn|ds_store)$#',
        '#(^|/)\.(env|git|svn|hg|aws|ssh|vscode|idea|htaccess|htpasswd)#',
        '#^/(cgi-bin|phpmyadmin|pma|myadmin|mysql|administrator|vendor|boaform|actuator|autodiscover|owa|ecp|hnap1|telescope|_ignition)(/|$)#',
    ];

    /** Exception-handler hook: queues the upsert for after the response when the 404 is worth logging. */
    public static function capture(Request $request): void
    {
        try {
            if (self::shouldLog($request)) {
                // defer(always: true): runs once after the response is sent (also for this 4xx response).
                $job = new RecordNotFound('/'.$request->path(), $request->headers->get('referer'), $request->userAgent());
                defer(fn () => $job->handle(), null, true);
            }
        } catch (Throwable) {
            // Never break the 404 page.
        }
    }

    public static function shouldLog(Request $request): bool
    {
        if (! in_array($request->getMethod(), ['GET', 'HEAD'], true) || $request->expectsJson()) {
            return false;
        }

        $path = Redirect::normalize('/'.$request->path());
        $first = explode('/', ltrim($path, '/'))[0];
        if (in_array($first, [...self::SKIP_PREFIXES, trim((string) config('ss.admin_path', 'admin'), '/')], true)) {
            return false;
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if ($extension !== '' && in_array($extension, self::ASSET_EXTENSIONS, true) && $first !== 'storage') {
            return false;
        }

        return ! self::isBotNoise($path);
    }

    public static function isBotNoise(string $path): bool
    {
        $path = Redirect::normalize($path);
        foreach (self::BOT_PATTERNS as $pattern) {
            if (preg_match($pattern, $path) === 1) {
                return true;
            }
        }

        return false;
    }

    /** Upsert of one 404 hit (runs after the response has been sent). */
    public static function record(string $path, ?string $referrer, ?string $userAgent): void
    {
        $path = Str::limit(Redirect::normalize($path), 500, '');
        $hash = hash('sha256', $path);
        $now = now();
        $referrer = $referrer !== null && $referrer !== '' ? Str::limit($referrer, 500, '') : null;
        $userAgent = $userAgent !== null && $userAgent !== '' ? Str::limit($userAgent, 255, '') : null;
        $touch = ['last_seen_at' => $now, 'last_referrer' => $referrer, 'last_user_agent' => $userAgent, 'updated_at' => $now];

        $updated = DB::table('not_found_logs')->where('path_hash', $hash)->update(['hits' => DB::raw('hits + 1')] + $touch);
        if ($updated > 0 || self::full()) {
            return;
        }

        // insertOrIgnore: a concurrent first hit of the same path cannot create a duplicate row.
        $inserted = DB::table('not_found_logs')->insertOrIgnore([
            'path' => $path,
            'path_hash' => $hash,
            'hits' => 1,
            'first_seen_at' => $now,
            'is_ignored' => false,
            'created_at' => $now,
        ] + $touch);

        if ($inserted === 0) {
            DB::table('not_found_logs')->where('path_hash', $hash)->update(['hits' => DB::raw('hits + 1')] + $touch);
        }
    }

    /** True when the row cap is reached (cached for 10 minutes, so a 404 flood does not count(*) on every hit). */
    private static function full(): bool
    {
        return (bool) Cache::remember(self::FULL_CACHE_KEY, 600, fn (): bool => NotFoundLog::query()->count() >= self::MAX_ROWS);
    }

    /** Deletes rows with fewer than 3 hits last seen more than 90 days ago (rows linked to a redirect are kept). */
    public static function purge(): int
    {
        Cache::forget(self::FULL_CACHE_KEY);

        return NotFoundLog::query()
            ->where('hits', '<', self::PURGE_MIN_HITS)
            ->where('last_seen_at', '<', now()->subDays(self::PURGE_DAYS))
            ->whereNull('redirect_id')
            ->delete();
    }
}
