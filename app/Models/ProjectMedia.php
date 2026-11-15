<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ProjectMediaRole;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Translatable\HasTranslations;

/** Project gallery rows (6.9). */
class ProjectMedia extends Model
{
    use HasTranslations;

    protected $table = 'project_media';

    /** @var list<string> */
    public array $translatable = ['caption', 'alt_override'];

    /** @var list<string> */
    protected $fillable = ['project_id', 'media_asset_id', 'role', 'caption', 'alt_override', 'sort'];

    protected function casts(): array
    {
        return ['role' => ProjectMediaRole::class, 'sort' => 'integer'];
    }

    /** @return BelongsTo<Project, $this> */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /** @return BelongsTo<MediaAsset, $this> */
    public function asset(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'media_asset_id');
    }
}
