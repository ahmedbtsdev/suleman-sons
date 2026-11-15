<?php

declare(strict_types=1);

namespace Database\Seeders\Concerns;

use App\Enums\ContentStatus;
use Database\Seeders\MediaAssetSeeder;
use Illuminate\Database\Eloquent\Model;

/**
 * Content seeding helper. Idempotent on the natural key, and deliberately create-only:
 * a re-run never overwrites copy that staff have edited in the CMS (BUILD-NOTES-A).
 */
trait SeedsPublishedContent
{
    /**
     * @param  class-string<Model>  $class
     * @param  array<string, mixed>  $keys
     * @param  array<string, mixed>  $attributes
     * @param  array<string, list<int>>  $relations
     */
    protected function seedPublished(string $class, array $keys, array $attributes, array $relations = [], bool $publish = true): Model
    {
        /** @var Model $model */
        $model = $class::query()->where($keys)->first();

        if ($model !== null) {
            return $model;
        }

        $model = new $class;
        $model->fill(array_merge($keys, $attributes));
        $model->save();

        foreach ($relations as $relation => $ids) {
            $model->{$relation}()->sync($ids);
        }

        if ($publish && method_exists($model, 'publish') && $model->status !== ContentStatus::Published) {
            $model->publish(null, 'published', 'Seeded from the approved design (resources/site-source/index.html)');
        }

        return $model;
    }

    protected function media(string $file): ?int
    {
        return MediaAssetSeeder::asset($file)?->id;
    }

    /**
     * Replaces "@file.jpg" values (recursively) by media asset ids.
     *
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    protected function resolveMedia(array $content): array
    {
        array_walk_recursive($content, function (mixed &$value): void {
            if (is_string($value) && str_starts_with($value, '@')) {
                $value = $this->media(substr($value, 1));
            }
        });

        return $content;
    }
}
