<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\ContentModel;
use App\Models\Concerns\HasSeo;
use App\Models\Concerns\HasSlugWithRedirects;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Services (6.5). */
class Service extends Model
{
    use ContentModel;
    use HasSeo;
    use HasSlugWithRedirects;
    use SoftDeletes;

    public const MEDIA_CLASSES = ['op-c-35', 'op-c-70', 'op-60-70', 'op-5-60', 'op-0-60', 'op-20-85', 'op-70-40', 'op-55-95', 'op-85-30'];

    public const DRAWINGS = [
        'red_structure_drawing' => 'Red structure cross-section',
        'grey_structure_drawing' => 'Grey structure wall section',
        'planning_drawing' => 'Planning plot drawing',
        'renovation_overlay' => 'Renovation traced overlay (over the photo)',
    ];

    /** @var list<string> */
    public array $translatable = ['name', 'short_description', 'scope_items', 'body', 'enquire_button_label', 'media_alt_override', 'inset_alt_override'];

    /** @var list<string> */
    protected $fillable = [
        'slug', 'number_label', 'name', 'short_description', 'scope_items', 'body', 'enquiry_type', 'enquire_button_label',
        'media_asset_id', 'media_alt_override', 'media_class', 'inset_media_asset_id', 'inset_alt_override', 'drawing_key', 'sort',
    ];

    protected function casts(): array
    {
        return ['sort' => 'integer'];
    }

    public function draftableRelations(): array
    {
        return ['stage_ids' => 'stages'];
    }

    /** @return BelongsTo<MediaAsset, $this> */
    public function media(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'media_asset_id');
    }

    /** @return BelongsTo<MediaAsset, $this> */
    public function insetMedia(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'inset_media_asset_id');
    }

    /** @return BelongsToMany<ConstructionStage, $this> */
    public function stages(): BelongsToMany
    {
        return $this->belongsToMany(ConstructionStage::class, 'service_stage');
    }

    public function enquireLabel(): string
    {
        $label = (string) $this->t('enquire_button_label');

        return $label !== '' ? $label : 'Enquire about '.$this->t('name');
    }

    /** Public path for a slug (10.3); used by SEO and the auto-301 on slug changes. */
    public function pathForSlug(string $slug): ?string
    {
        return '/services/'.$slug;
    }
}
