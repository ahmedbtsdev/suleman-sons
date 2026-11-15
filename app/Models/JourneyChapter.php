<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\LocalizedContent;
use App\Models\Concerns\ContentModel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Journey chapters (6.7). `key` is a locked slot (each chapter has its own drawing). */
class JourneyChapter extends Model
{
    use ContentModel;

    public const KEYS = ['vision', 'foundation', 'red_structure', 'grey_structure', 'finishing'];

    /** @var list<string> */
    public array $translatable = ['nav_label', 'label', 'title', 'body', 'media_alt_override'];

    /** @var list<string> */
    protected $fillable = ['key', 'nav_label', 'label', 'title', 'body', 'media_asset_id', 'media_alt_override', 'construction_stage_id', 'extras', 'sort'];

    protected function casts(): array
    {
        return ['extras' => LocalizedContent::class, 'sort' => 'integer'];
    }

    /** @return BelongsTo<MediaAsset, $this> */
    public function media(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'media_asset_id');
    }

    /** @return BelongsTo<ConstructionStage, $this> */
    public function stage(): BelongsTo
    {
        return $this->belongsTo(ConstructionStage::class, 'construction_stage_id');
    }

    /** @return array<string, mixed> */
    public function extrasFor(?string $locale = null): array
    {
        return LocalizedContent::resolve($this->extras, $locale ?? app()->getLocale());
    }
}
