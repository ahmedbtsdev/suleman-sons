<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Redirect;
use Illuminate\Support\Str;

/**
 * 10.3: auto-slug from the English name/title when the slug is empty; when the slug of a saved
 * record changes (directly or on publish of a draft), a 301 redirect from the old public path to the
 * new one is created (source=auto). Loops are prevented by deleting any redirect whose from_path equals
 * the new path; earlier redirects that pointed at the old path are re-pointed (no chains).
 * The model provides pathForSlug() (HasSeo) and may set `protected string $slugSource = 'title';`.
 */
trait HasSlugWithRedirects
{
    public static function bootHasSlugWithRedirects(): void
    {
        static::saving(function (self $model): void {
            // System pages (home) keep their slug (10.3).
            if ($model->exists && $model->isDirty('slug') && (bool) ($model->getOriginal('is_system') ?? false)) {
                $model->slug = $model->getOriginal('slug');
            }

            if (blank($model->slug)) {
                $attribute = $model->slugSourceAttribute();
                $value = method_exists($model, 'getTranslation') && in_array($attribute, $model->getTranslatableAttributes(), true)
                    ? $model->getTranslation($attribute, 'en', false)
                    : $model->getAttribute($attribute);
                $model->slug = Str::slug((string) $value);
            }
        });

        static::updated(function (self $model): void {
            if (! $model->wasChanged('slug') || blank($model->getOriginal('slug'))) {
                return;
            }

            // A record that was never public has no old URL worth keeping.
            $was = $model->getOriginal('status');
            if (method_exists($model, 'isLive') && ($was instanceof \BackedEnum ? $was->value : $was) !== 'published') {
                return;
            }

            $old = $model->pathForSlug((string) $model->getOriginal('slug'));
            $new = $model->pathForSlug((string) $model->slug);
            if ($old !== null && $new !== null && $old !== $new) {
                self::recordSlugRedirect($old, $new);
            }
        });
    }

    public function slugSourceAttribute(): string
    {
        return property_exists($this, 'slugSource') ? $this->slugSource : 'name';
    }

    public static function recordSlugRedirect(string $old, string $new): Redirect
    {
        $old = Redirect::normalize($old);
        $new = Redirect::normalize($new);

        Redirect::query()->where('from_path_hash', hash('sha256', $new))->delete();

        Redirect::query()->where('to_url', $old)->get()->each(fn (Redirect $r) => $r->update(['to_url' => $new]));

        /** @var Redirect $redirect */
        $redirect = Redirect::query()->firstOrNew(['from_path_hash' => hash('sha256', $old)]);
        $redirect->fill([
            'from_path' => $old, 'to_url' => $new, 'status_code' => 301, 'match_type' => 'exact',
            'is_active' => true, 'source' => 'auto', 'created_by' => auth()->id(),
        ])->save();

        return $redirect;
    }
}
