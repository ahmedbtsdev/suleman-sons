<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\ContentModel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Team members (6.11), shown in the home "Our team" section. The real team is added by the 2026_11_27 migration (owner-provided). */
class TeamMember extends Model
{
    use ContentModel;
    use SoftDeletes;

    /** @var list<string> */
    public array $translatable = ['role_title', 'bio'];

    /** @var list<string> */
    protected $fillable = ['name', 'role_title', 'bio', 'experience_years', 'phone_e164', 'phone_is_whatsapp', 'photo_media_asset_id', 'show_on_site', 'sort'];

    protected function casts(): array
    {
        return ['show_on_site' => 'boolean', 'sort' => 'integer', 'experience_years' => 'integer', 'phone_is_whatsapp' => 'boolean'];
    }

    /** @return BelongsTo<MediaAsset, $this> */
    public function photo(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'photo_media_asset_id');
    }
}
