<?php

declare(strict_types=1);

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Nested JSON content keyed by locale: {"en": {...}, "ur": {...}} (6.3).
 * `en` is required; other locales fall back to `en` field by field (see resolve()).
 *
 * @implements CastsAttributes<array<string, array<string, mixed>>|null, array<string, mixed>|null>
 */
class LocalizedContent implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?array
    {
        if ($value === null || $value === '') {
            return null;
        }

        $decoded = is_array($value) ? $value : json_decode((string) $value, true);

        return is_array($decoded) ? $decoded : null;
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): array
    {
        if ($value === null) {
            return [$key => null];
        }

        return [$key => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)];
    }

    /**
     * Content for one locale, falling back to `en` field by field (recursively for objects).
     *
     * @param  array<string, mixed>|null  $content
     * @return array<string, mixed>
     */
    public static function resolve(?array $content, string $locale): array
    {
        $en = (array) ($content['en'] ?? []);

        if ($locale === 'en' || ! isset($content[$locale]) || ! is_array($content[$locale])) {
            return $en;
        }

        return self::merge($en, $content[$locale]);
    }

    /**
     * @param  array<string, mixed>  $base
     * @param  array<string, mixed>  $over
     * @return array<string, mixed>
     */
    private static function merge(array $base, array $over): array
    {
        foreach ($over as $k => $v) {
            if ($v === null || $v === '') {
                continue;
            }

            $base[$k] = (is_array($v) && isset($base[$k]) && is_array($base[$k]) && ! array_is_list($v))
                ? self::merge($base[$k], $v)
                : $v;
        }

        return $base;
    }
}
