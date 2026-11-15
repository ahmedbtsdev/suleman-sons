<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\SeoMeta;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/**
 * 6.13: pages, services, projects and material guides morphOne a seo_meta row (English row; other
 * locales are separate rows read with seoMetaFor()). The model defines its public path.
 */
trait HasSeo
{
    /** @return MorphOne<SeoMeta, $this> */
    public function seoMeta(): MorphOne
    {
        return $this->morphOne(SeoMeta::class, 'seoable')->where('locale', 'en');
    }

    public function seoMetaFor(string $locale): ?SeoMeta
    {
        if ($locale === 'en') {
            return $this->relationLoaded('seoMeta') ? $this->getRelation('seoMeta') : $this->seoMeta()->first();
        }

        return SeoMeta::query()->where('seoable_type', $this->getMorphClass())->where('seoable_id', $this->getKey())->where('locale', $locale)->first();
    }

    /** Public path of this record, e.g. /services/red-structure (null = no public URL). */
    public function publicPath(): ?string
    {
        return $this->pathForSlug((string) $this->slug);
    }

    abstract public function pathForSlug(string $slug): ?string;
}
