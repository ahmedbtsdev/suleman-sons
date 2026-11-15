<?php

declare(strict_types=1);

namespace App\Services\StaticExport;

use Closure;

/**
 * Extra pages for the static export besides `/` and the legal pages (the optional blog registers
 * `/blog` and `/blog/{slug}` here while it has published posts).
 */
final class StaticExportPages
{
    /** @var array<string, Closure(): array<string, Closure(): string>> */
    private static array $providers = [];

    /** @param  Closure(): array<string, Closure(): string>  $provider  path => renderer */
    public static function register(string $name, Closure $provider): void
    {
        self::$providers[$name] = $provider;
    }

    /** @return array<string, Closure(): string> */
    public static function extra(): array
    {
        $pages = [];
        foreach (self::$providers as $provider) {
            $pages += $provider();
        }

        return $pages;
    }
}
