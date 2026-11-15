<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\ContentModel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Header, mega menu, footer and legal links (6.11). */
class NavigationItem extends Model
{
    use ContentModel;

    public const MENUS = ['header' => 'Header', 'mega' => 'Mega menu', 'footer' => 'Footer', 'legal' => 'Legal'];

    public const LINK_TYPES = ['anchor' => 'Section anchor', 'page' => 'Page', 'service' => 'Service', 'url' => 'URL'];

    /** @var list<string> */
    public array $translatable = ['group_heading', 'label'];

    /** @var list<string> */
    protected $fillable = [
        'menu', 'group_heading', 'parent_id', 'label', 'link_type', 'anchor', 'page_id', 'service_id', 'url',
        'opens_new_tab', 'is_button', 'has_mega', 'is_active', 'sort',
    ];

    protected function casts(): array
    {
        return [
            'opens_new_tab' => 'boolean',
            'is_button' => 'boolean',
            'has_mega' => 'boolean',
            'is_active' => 'boolean',
            'sort' => 'integer',
        ];
    }

    /** @return BelongsTo<self, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** @return HasMany<self, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort');
    }

    /** @return BelongsTo<Page, $this> */
    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    /** @return BelongsTo<Service, $this> */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
}
