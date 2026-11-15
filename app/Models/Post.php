<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\ContentModel;
use App\Models\Concerns\HasSeo;
use App\Models\Concerns\HasSlugWithRedirects;
use App\Support\RichTextFields;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Blog posts (optional M12, track J): drafts/revisions/preview/scheduling (6.2), seo_meta (10.1),
 * auto-301 on slug change (10.3), `/blog/{slug}`. The blog starts empty: no seeded posts.
 *
 * @property int $id
 * @property string $slug
 * @property int|null $post_category_id
 * @property int|null $cover_media_asset_id
 * @property string|null $author_name
 */
class Post extends Model
{
    use ContentModel;
    use HasSeo;
    use HasSlugWithRedirects;
    use SoftDeletes;

    protected string $slugSource = 'title';

    /** @var list<string> */
    public array $translatable = ['title', 'summary', 'body', 'cover_alt_override'];

    /** @var list<string> */
    protected $fillable = ['slug', 'title', 'summary', 'body', 'post_category_id', 'cover_media_asset_id', 'cover_alt_override', 'author_name', 'sort'];

    protected function casts(): array
    {
        return ['sort' => 'integer', 'post_category_id' => 'integer', 'cover_media_asset_id' => 'integer'];
    }

    protected static function booted(): void
    {
        // 15.1: the body is rich text, sanitized on save (live column and draft copy), like Page/Service bodies.
        static::saving(fn (Post $post) => RichTextFields::sanitize($post, ['body']));
    }

    /** @return BelongsTo<PostCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(PostCategory::class, 'post_category_id');
    }

    /** @return BelongsTo<MediaAsset, $this> */
    public function cover(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'cover_media_asset_id');
    }

    /** @param Builder<static> $query */
    public function scopeLatestFirst(Builder $query): void
    {
        $query->orderByDesc('published_at')->orderByDesc('id');
    }

    public function pathForSlug(string $slug): ?string
    {
        return '/blog/'.$slug;
    }

    /** True while at least one post is published (the blog and its links exist only then). */
    public static function hasPublished(): bool
    {
        return static::query()->published()->exists();
    }

    /** A navigation URL that points at the blog while it has no published posts (it is then hidden). */
    public static function hidesLink(string $url): bool
    {
        $path = '/'.trim((string) parse_url($url, PHP_URL_PATH), '/');

        return ($path === '/blog' || str_starts_with($path, '/blog/')) && ! self::hasPublished();
    }
}
