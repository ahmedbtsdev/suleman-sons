<?php

declare(strict_types=1);

namespace App\Services\StaticExport;

/**
 * 13.6: request-independent switch that is on only while `site:export` renders a page.
 *
 * While it is off (every normal request) nothing changes in the site output: `@cms()` prints nothing and
 * the layout keeps its SS_CONFIG. While it is on, the layout points SS_CONFIG at the export's API base,
 * adds `hydrate`/`static`, loads ss-hydrate.js, and the partials print their `data-cms-key` attributes.
 */
final class ExportMode
{
    private static bool $active = false;

    private static string $apiBase = '';

    private static bool $hydrate = false;

    /**
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public static function run(string $apiBase, bool $hydrate, callable $callback): mixed
    {
        $previous = [self::$active, self::$apiBase, self::$hydrate];
        self::$active = true;
        self::$apiBase = rtrim($apiBase, '/');
        self::$hydrate = $hydrate;

        try {
            return $callback();
        } finally {
            [self::$active, self::$apiBase, self::$hydrate] = $previous;
        }
    }

    public static function active(): bool
    {
        return self::$active;
    }

    public static function hydrate(): bool
    {
        return self::$active && self::$hydrate;
    }

    /**
     * The layout's SS_CONFIG, adjusted for the static copy (unchanged outside an export).
     *
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    public static function adjustConfig(array $config): array
    {
        if (! self::$active) {
            return $config;
        }

        return array_merge($config, [
            'apiBase' => self::$apiBase,
            'enquiryEndpoint' => self::$apiBase.'/enquiries',
            'static' => true,
            'hydrate' => self::$hydrate,
            'hydrateTimeout' => (int) config('ss.static_export.hydrate_timeout_ms', 5000),
        ]);
    }

    /** ` data-cms-key="…"` (plus `data-cms-html` for sanitized HTML values) during an export; '' otherwise. */
    public static function attr(string $key, bool $html = false): string
    {
        if (! self::$hydrate) {
            return '';
        }

        return ' data-cms-key="'.e($key).'"'.($html ? ' data-cms-html' : '');
    }
}
