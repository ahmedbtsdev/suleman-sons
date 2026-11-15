<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\ContentModel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Team members (6.11). None seeded: never invent people. */
class TeamMember extends Model
{
    use ContentModel;
    use SoftDeletes;

    /** @var list<string> */
    public array $translatable = ['role_title', 'bio'];

    /** @var list<string> */
    protected $fillable = ['name', 'role_title', 'bio', 'photo_media_asset_id', 'show_on_site', 'sort'];

    protected function casts(): array
    {
        return ['show_on_site' => 'boolean', 'sort' => 'integer'];
    }

    /** @return BelongsTo<MediaAsset, $this> */
    public function photo(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'photo_media_asset_id');
    }
}
