<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ProjectWorkStatus;
use App\Models\Concerns\ContentModel;
use App\Models\Concerns\HasSeo;
use App\Models\Concerns\HasSlugWithRedirects;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Portfolio projects (6.9). All seeded cards are stock samples (is_sample = true). */
class Project extends Model
{
    use ContentModel;
    use HasSeo;
    use HasSlugWithRedirects;

    protected string $slugSource = 'title';

    use SoftDeletes;

    /** @var list<string> */
    public array $translatable = ['title', 'type_label', 'scope', 'summary', 'body', 'cover_alt_override'];

    /** @var list<string> */
    protected $fillable = [
        'slug', 'title', 'project_category_id', 'type_label', 'scope', 'summary', 'body', 'city', 'area_locality',
        'plot_size_text', 'covered_area_sqft', 'floors', 'work_status', 'started_on', 'completed_on', 'is_sample',
        'is_featured', 'show_on_home', 'cover_media_asset_id', 'cover_alt_override', 'cover_class', 'drawing_key',
        'overlay_key', 'sort',
    ];

    protected function casts(): array
    {
        return [
            'is_sample' => 'boolean',
            'is_featured' => 'boolean',
            'show_on_home' => 'boolean',
            'work_status' => ProjectWorkStatus::class,
            'started_on' => 'date',
            'completed_on' => 'date',
            'covered_area_sqft' => 'decimal:2',
            'floors' => 'integer',
            'sort' => 'integer',
        ];
    }

    /** @return BelongsTo<ProjectCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ProjectCategory::class, 'project_category_id');
    }

    /** @return BelongsTo<MediaAsset, $this> */
    public function cover(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'cover_media_asset_id');
    }

    /** @return HasMany<ProjectMedia, $this> */
    public function gallery(): HasMany
    {
        return $this->hasMany(ProjectMedia::class)->orderBy('sort');
    }

    /** Public path for a slug (10.3); used by SEO and the auto-301 on slug changes. */
    public function pathForSlug(string $slug): ?string
    {
        return '/projects/'.$slug;
    }
}
