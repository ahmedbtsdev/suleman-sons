<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\ContentModel;
use App\Models\Concerns\HasSeo;
use App\Models\Concerns\HasSlugWithRedirects;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Pages (6.3): home (system), privacy, terms, generic. */
class Page extends Model
{
    use ContentModel;
    use HasSeo;
    use HasSlugWithRedirects;

    protected string $slugSource = 'title';

    use SoftDeletes;

    /** @var list<string> */
    public array $translatable = ['title', 'body'];

    /** @var list<string> */
    protected $fillable = ['slug', 'title', 'template', 'body', 'is_system', 'sort'];

    protected function casts(): array
    {
        return ['is_system' => 'boolean', 'sort' => 'integer'];
    }

    /** @return HasMany<PageSection, $this> */
    public function sections(): HasMany
    {
        return $this->hasMany(PageSection::class)->orderBy('sort');
    }

    public static function home(): ?self
    {
        return static::query()->where('slug', 'home')->first();
    }

    /** Public path for a slug (10.3); used by SEO and the auto-301 on slug changes. */
    public function pathForSlug(string $slug): ?string
    {
        return $slug === 'home' ? '/' : '/'.$slug;
    }
}
