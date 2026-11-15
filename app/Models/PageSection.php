<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\LocalizedContent;
use App\Cms\SectionTypeRegistry;
use App\Cms\SectionTypes\SectionType;
use App\Models\Concerns\ContentModel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One home-page section (6.3). `type` selects a SectionType class; `content` is {locale: {...}}.
 *
 * @property array<string, array<string, mixed>>|null $content
 */
class PageSection extends Model
{
    use ContentModel;

    /** @var list<string> */
    public array $translatable = ['sheet_label'];

    /** @var list<string> */
    protected $fillable = ['page_id', 'key', 'type', 'anchor_id', 'sheet_label', 'content', 'is_visible', 'sort', 'nav_ground'];

    protected function casts(): array
    {
        return [
            'content' => LocalizedContent::class,
            'is_visible' => 'boolean',
            'sort' => 'integer',
        ];
    }

    /** @return BelongsTo<Page, $this> */
    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    /** @return array<string, mixed> content for a locale with field-by-field `en` fallback */
    public function contentFor(?string $locale = null): array
    {
        return LocalizedContent::resolve($this->content, $locale ?? app()->getLocale());
    }

    /** @return class-string<SectionType> */
    public function sectionType(): string
    {
        return SectionTypeRegistry::get($this->type);
    }
}
