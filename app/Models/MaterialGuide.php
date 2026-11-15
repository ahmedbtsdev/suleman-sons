<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\LocalizedContent;
use App\Enums\MaterialGuideKind;
use App\Models\Concerns\ContentModel;
use App\Models\Concerns\HasSeo;
use App\Models\Concerns\HasSlugWithRedirects;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Route;

/** Materials & finishing guide entries (6.10). */
class MaterialGuide extends Model
{
    use ContentModel;
    use HasSeo;
    use HasSlugWithRedirects;
    use SoftDeletes;

    public const TEXTURES = ['tex-steel', 'tex-brick', 'tex-sand', 'tex-membrane', 'tex-conduit', 'tex-door'];

    /** @var list<string> */
    public array $translatable = ['name', 'summary', 'body', 'media_alt_override', 'texture_aria_label'];

    /** @var list<string> */
    protected $fillable = [
        'slug', 'kind', 'number_label', 'name', 'summary', 'body', 'visual_type', 'media_asset_id', 'media_alt_override',
        'media_class', 'texture_key', 'texture_aria_label', 'diagram_key', 'comparison', 'sort',
    ];

    protected function casts(): array
    {
        return ['kind' => MaterialGuideKind::class, 'comparison' => LocalizedContent::class, 'sort' => 'integer'];
    }

    /** @return BelongsTo<MediaAsset, $this> */
    public function media(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'media_asset_id');
    }

    /** @return array<string, mixed> */
    public function comparisonFor(?string $locale = null): array
    {
        return LocalizedContent::resolve($this->comparison, $locale ?? app()->getLocale());
    }

    /** Public path for a slug (10.3); used by SEO and the auto-301 on slug changes. */
    public function pathForSlug(string $slug): ?string
    {
        // /guides/{slug} is optional (10.3) and not routed in Phase 1: no public URL, so no auto-301 either.
        return Route::has('site.guides.show') ? '/guides/'.$slug : null;
    }
}
