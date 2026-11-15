<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Models\MediaAsset;
use App\Models\Page;
use App\Models\Project;
use App\Settings\BrandingSettings;
use App\Settings\SeoSettings;
use Illuminate\Database\Eloquent\Model;

/**
 * 10.1: resolves the head tags of a public page in this order: explicit seo_meta → model fields
 * (title/summary/cover) → SeoSettings defaults. title_template is applied unless meta_title starts
 * with "!" (raw). allow_indexing=false (default until launch) forces noindex on every page (10.6).
 */
final class SeoResolver
{
    /**
     * @param  array{title?: ?string, description?: ?string, path?: ?string, noindex?: bool}  $fallback  for pages without a model (e.g. /projects)
     * @return array{title: string, description: string, canonical: string, robots: ?string, indexable: bool, og_title: string, og_description: string, og_image: ?string, og_image_alt: ?string, twitter_card: string, schema_type: ?string, schema_extra: array<string, mixed>, alternates: list<array{hreflang: string, href: string}>}
     */
    public static function for(?Model $model, ?string $locale = null, array $fallback = []): array
    {
        $locale ??= app()->getLocale();
        $settings = app(SeoSettings::class);
        $meta = $model !== null && method_exists($model, 'seoMetaFor') ? $model->seoMetaFor($locale) : null;
        $isHome = $model instanceof Page && $model->slug === 'home';

        // Title.
        $raw = (string) ($meta?->meta_title ?? '');
        if ($raw !== '') {
            $title = str_starts_with($raw, '!') ? ltrim(substr($raw, 1)) : self::template($settings->title_template, $raw);
        } elseif (! $isHome && ($field = self::field($model, ['title', 'name'], $locale) ?? ($fallback['title'] ?? null)) !== null) {
            $title = self::template($settings->title_template, $field);
        } else {
            $title = $settings->default_meta_title;
        }

        $description = (string) ($meta?->meta_description
            ?: ($isHome ? null : self::field($model, ['summary', 'short_description', 'scope'], $locale))
            ?: ($fallback['description'] ?? null)
            ?: $settings->default_meta_description);

        // Open Graph image: explicit → model cover/panel image → SEO default → branding default.
        $asset = self::asset($meta?->og_image_asset_id)
            ?? self::asset($model?->getAttribute('cover_media_asset_id'))
            ?? self::asset($model?->getAttribute('media_asset_id'))
            ?? self::asset($settings->default_og_asset_id)
            ?? self::asset(app(BrandingSettings::class)->og_default_asset_id);

        $path = $model !== null && method_exists($model, 'publicPath') ? (string) $model->publicPath() : (string) ($fallback['path'] ?? '/'.ltrim(request()->path(), '/'));
        // 10.7: a model page in a prefixed locale (/ur/...) is canonical to its own localized URL.
        $canonical = $meta?->canonical_url ?: self::absolute($model !== null ? Hreflang::localizedPath($path, $locale) : $path);

        $index = $settings->allow_indexing
            && ($meta?->robots_index ?? true)
            && ! ($model instanceof Project && $model->is_sample)
            && empty($fallback['noindex']);
        $follow = $meta?->robots_follow ?? true;
        $robots = $index && $follow && blank($meta?->robots_extra)
            ? null // default (index, follow): no tag, as on the source page
            : implode(', ', array_filter([$index ? null : 'noindex', $follow ? null : 'nofollow', $index ? $meta?->robots_extra : null]));

        return [
            'title' => $title,
            'description' => $description,
            'canonical' => $canonical,
            'robots' => $robots,
            'indexable' => $index,
            'og_title' => (string) ($meta?->og_title ?: $title),
            'og_description' => (string) ($meta?->og_description ?: $description),
            'og_image' => $asset !== null ? url($asset->url()) : null,
            'og_image_alt' => $asset?->altText(),
            'twitter_card' => (string) ($meta?->twitter_card ?: 'summary_large_image'),
            'schema_type' => $meta?->schema_type ?: null,
            'schema_extra' => is_array($meta?->schema_extra) ? $meta->schema_extra : [],
            // 10.7 (track H): empty unless hreflang is enabled and the record has content in another locale.
            'alternates' => Hreflang::alternates($model, $path),
        ];
    }

    /** Absolute public URL for a path (PUBLIC_SITE_URL, else APP_URL). */
    public static function absolute(string $path): string
    {
        $base = rtrim((string) (config('ss.public_site_url') ?: config('app.url')), '/');

        return $base.'/'.ltrim($path === '/' ? '' : $path, '/');
    }

    private static function template(string $template, string $title): string
    {
        return str_contains($template, '{title}') ? str_replace('{title}', $title, $template) : $title;
    }

    /** @param list<string> $attributes */
    private static function field(?Model $model, array $attributes, string $locale): ?string
    {
        if ($model === null) {
            return null;
        }

        foreach ($attributes as $attribute) {
            $value = method_exists($model, 'isTranslatableAttribute') && $model->isTranslatableAttribute($attribute)
                ? $model->getTranslation($attribute, $locale)
                : $model->getAttribute($attribute);
            if (is_string($value) && trim($value) !== '') {
                return trim(strip_tags($value));
            }
        }

        return null;
    }

    private static function asset(mixed $id): ?MediaAsset
    {
        return is_numeric($id) ? MediaAsset::query()->with('media')->find((int) $id) : null;
    }
}
