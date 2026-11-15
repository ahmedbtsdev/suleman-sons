<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Content\ContentVersion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Per-item SEO meta (10.1 / 14.3), one row per model per locale. Saving bumps the content version. */
class SeoMeta extends Model
{
    public const CHANGEFREQ = ['always', 'hourly', 'daily', 'weekly', 'monthly', 'yearly', 'never'];

    protected $table = 'seo_meta';

    /** @var list<string> */
    protected $fillable = [
        'locale', 'meta_title', 'meta_description', 'og_title', 'og_description', 'og_image_asset_id', 'twitter_card',
        'canonical_url', 'robots_index', 'robots_follow', 'robots_extra', 'schema_type', 'schema_extra', 'focus_keyword',
        'breadcrumb_label', 'sitemap_include', 'sitemap_priority', 'sitemap_changefreq',
    ];

    /** @var array<string, mixed> */
    protected $attributes = [
        'locale' => 'en',
        'twitter_card' => 'summary_large_image',
        'robots_index' => true,
        'robots_follow' => true,
        'sitemap_include' => true,
        'sitemap_priority' => 0.5,
        'sitemap_changefreq' => 'monthly',
    ];

    protected function casts(): array
    {
        return [
            'robots_index' => 'boolean',
            'robots_follow' => 'boolean',
            'sitemap_include' => 'boolean',
            'sitemap_priority' => 'decimal:1',
            'schema_extra' => 'array',
            'seo_issues' => 'array',
            'audited_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => ContentVersion::bump());
        static::deleted(fn () => ContentVersion::bump());
    }

    /** @return MorphTo<Model, $this> */
    public function seoable(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return BelongsTo<MediaAsset, $this> */
    public function ogImage(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'og_image_asset_id');
    }
}
