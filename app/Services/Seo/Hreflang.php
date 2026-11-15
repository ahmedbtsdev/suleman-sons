<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Settings\SeoSettings;
use Illuminate\Database\Eloquent\Model;
use Throwable;

/**
 * 10.7 hreflang plumbing (disabled by default). Public URLs of a non-default locale are /{locale}/...
 * (routes/site-phase2.php registers them only for locales in APP_SUPPORTED_LOCALES). Alternates are
 * emitted only when SeoSettings.hreflang_enabled is on, more than one locale is supported, and the
 * record really has content in that locale: never an alternate that points to an untranslated page.
 * The assistant's Roman Urdu (question_ru) is assistant data, not the "ur" locale.
 */
final class Hreflang
{
    public const RTL_LOCALES = ['ur', 'ar', 'fa'];

    /** Fields that tell whether a record has content in a locale (first one present on the model wins). */
    private const CONTENT_FIELDS = ['title', 'name'];

    public static function defaultLocale(): string
    {
        return (string) config('app.locale', 'en');
    }

    /** @return list<string> */
    public static function supportedLocales(): array
    {
        $locales = array_values(array_filter(array_map('trim', (array) config('app.supported_locales', ['en']))));

        return $locales === [] ? [self::defaultLocale()] : $locales;
    }

    /**
     * Locales that get a URL prefix (every supported locale except the default).
     *
     * @return list<string>
     */
    public static function prefixedLocales(): array
    {
        return array_values(array_filter(
            self::supportedLocales(),
            fn (string $l): bool => $l !== self::defaultLocale() && preg_match('/^[a-z]{2}(-[a-z]{2})?$/i', $l) === 1,
        ));
    }

    public static function enabled(): bool
    {
        if (count(self::supportedLocales()) < 2) {
            return false;
        }

        try {
            return app(SeoSettings::class)->hreflang_enabled;
        } catch (Throwable) {
            return false;
        }
    }

    public static function isRtl(?string $locale = null): bool
    {
        return in_array(strtolower(substr($locale ?? app()->getLocale(), 0, 2)), self::RTL_LOCALES, true);
    }

    /** /services/x → /ur/services/x for a prefixed locale; unchanged for the default locale. */
    public static function localizedPath(string $path, string $locale): string
    {
        $path = '/'.ltrim($path, '/');

        return $locale === self::defaultLocale() ? $path : '/'.$locale.($path === '/' ? '' : $path);
    }

    /**
     * <link rel="alternate"> entries for a page (empty unless enabled and at least one other locale has content).
     *
     * @return list<array{hreflang: string, href: string}>
     */
    public static function alternates(?Model $model, string $path): array
    {
        if (! self::enabled() || $model === null) {
            return [];
        }

        $locales = array_values(array_filter(self::supportedLocales(), fn (string $l): bool => self::hasContent($model, $l)));
        if (count($locales) < 2) {
            return [];
        }

        $out = array_map(fn (string $l): array => ['hreflang' => $l, 'href' => SeoResolver::absolute(self::localizedPath($path, $l))], $locales);

        try {
            $xDefault = app(SeoSettings::class)->x_default_locale ?: self::defaultLocale();
        } catch (Throwable) {
            $xDefault = self::defaultLocale();
        }
        if (in_array($xDefault, $locales, true)) {
            $out[] = ['hreflang' => 'x-default', 'href' => SeoResolver::absolute(self::localizedPath($path, $xDefault))];
        }

        return $out;
    }

    public static function hasContent(Model $model, string $locale): bool
    {
        if ($locale === self::defaultLocale()) {
            return true;
        }

        if (! method_exists($model, 'getTranslation') || ! method_exists($model, 'isTranslatableAttribute')) {
            return false;
        }

        foreach (self::CONTENT_FIELDS as $field) {
            if ($model->isTranslatableAttribute($field)) {
                return filled($model->getTranslation($field, $locale, false));
            }
        }

        return false;
    }
}
