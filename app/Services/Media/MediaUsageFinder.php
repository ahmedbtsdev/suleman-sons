<?php

declare(strict_types=1);

namespace App\Services\Media;

use App\Models\MediaAsset;
use App\Settings\BrandingSettings;
use App\Settings\SeoSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * "Used in: Hero, Service: Residential…" (6.4). Deleting an asset that is in use is blocked.
 * Tables that do not exist yet are skipped, so the finder works at every milestone.
 */
final class MediaUsageFinder
{
    /** table => [column => label prefix, '_label' => display column] */
    private const COLUMNS = [
        'services' => ['media_asset_id' => 'Service', 'inset_media_asset_id' => 'Service inset', '_label' => 'name'],
        'projects' => ['cover_media_asset_id' => 'Project', '_label' => 'title'],
        'project_media' => ['media_asset_id' => 'Project media', '_label' => 'id'],
        'journey_chapters' => ['media_asset_id' => 'Journey chapter', '_label' => 'title'],
        'material_guides' => ['media_asset_id' => 'Material guide', '_label' => 'name'],
        'team_members' => ['photo_media_asset_id' => 'Team member', '_label' => 'name'],
        'posts' => ['cover_media_asset_id' => 'Post', '_label' => 'title'],
        'seo_meta' => ['og_image_asset_id' => 'SEO image', '_label' => 'seoable_type'],
    ];

    /** @return list<string> */
    public function usages(MediaAsset $asset): array
    {
        $id = $asset->getKey();
        $found = [];

        foreach (self::COLUMNS as $table => $columns) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $labelColumn = $columns['_label'];
            unset($columns['_label']);

            foreach ($columns as $column => $prefix) {
                if (! Schema::hasColumn($table, $column)) {
                    continue;
                }

                foreach (DB::table($table)->where($column, $id)->pluck($labelColumn) as $label) {
                    $found[] = $prefix.': '.$this->label($label);
                }
            }
        }

        if (Schema::hasTable('page_sections')) {
            foreach (DB::table('page_sections')->select(['key', 'content'])->get() as $row) {
                $content = json_decode((string) $row->content, true);

                if (is_array($content) && $this->containsAssetId($content, $id)) {
                    $found[] = 'Section: '.$row->key;
                }
            }
        }

        try {
            $branding = app(BrandingSettings::class);
            foreach (['logo_asset_id' => 'Logo', 'logo_light_asset_id' => 'Light logo', 'favicon_asset_id' => 'Favicon',
                'apple_touch_icon_asset_id' => 'Apple touch icon', 'og_default_asset_id' => 'Default share image'] as $prop => $label) {
                if ($branding->{$prop} === $id) {
                    $found[] = 'Branding: '.$label;
                }
            }

            if (app(SeoSettings::class)->default_og_asset_id === $id) {
                $found[] = 'SEO: default share image';
            }
        } catch (Throwable) {
            // Settings not migrated yet.
        }

        return array_values(array_unique($found));
    }

    public function isUsed(MediaAsset $asset): bool
    {
        return $this->usages($asset) !== [];
    }

    /** @return list<int> ids of every asset referenced anywhere */
    public function usedIds(): array
    {
        return MediaAsset::query()->pluck('id')
            ->filter(fn (int $id): bool => $this->usages((new MediaAsset)->forceFill(['id' => $id])) !== [])
            ->values()->all();
    }

    /** @param array<mixed> $data */
    private function containsAssetId(array $data, int $id): bool
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                if ($this->containsAssetId($value, $id)) {
                    return true;
                }
            } elseif (is_string($key) && (str_ends_with($key, 'media') || str_ends_with($key, '_image') || str_ends_with($key, 'asset_id')) && (int) $value === $id && $value !== null && $value !== '') {
                return true;
            }
        }

        return false;
    }

    private function label(mixed $value): string
    {
        if (is_string($value) && str_starts_with($value, '{')) {
            $decoded = json_decode($value, true);
            if (is_array($decoded)) {
                return (string) ($decoded['en'] ?? reset($decoded));
            }
        }

        return (string) $value;
    }
}
