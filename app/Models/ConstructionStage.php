<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\RateUnit;
use App\Models\Concerns\HasDraftsAndRevisions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Translatable\HasTranslations;

// Stage model (BACKEND-PLAN 6.6). Draftable content (6.2): `status` is cast to App\Enums\ContentStatus by
// HasDraftsAndRevisions. The estimator reads the live columns (is_active), never pending_changes.
class ConstructionStage extends Model
{
    use HasDraftsAndRevisions, HasTranslations, LogsActivity;

    protected $table = 'construction_stages';

    protected $fillable = [
        'key', 'name', 'short_name', 'summary', 'description', 'scope_items', 'excludes_items',
        'color_token', 'is_priced', 'applies_storey_factor', 'default_rate_unit', 'is_active', 'sort',
    ];

    /** @var list<string> */
    public array $translatable = ['name', 'short_name', 'summary', 'description', 'scope_items', 'excludes_items'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'is_priced' => 'boolean',
            'applies_storey_factor' => 'boolean',
            'is_active' => 'boolean',
            'sort' => 'integer',
            'default_rate_unit' => RateUnit::class,
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontSubmitEmptyLogs()->useLogName('estimator');
    }

    /** The four seeded keys (6.6). They cannot be deleted while a rate line or package references them. */
    public const SEEDED_KEYS = ['foundation', 'red_structure', 'grey_structure', 'finishing'];

    /**
     * @return BelongsToMany<ProjectPackage, $this>
     */
    public function packages(): BelongsToMany
    {
        return $this->belongsToMany(ProjectPackage::class, 'package_stage');
    }

    /**
     * @return HasMany<RateLine, $this>
     */
    public function rateLines(): HasMany
    {
        return $this->hasMany(RateLine::class);
    }

    /**
     * True when the stage key is referenced by a rate line or a package (6.6 delete guard).
     */
    public function isReferenced(): bool
    {
        return $this->rateLines()->exists() || $this->packages()->exists();
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort')->orderBy('id');
    }

    protected static function booted(): void
    {
        // The key is immutable after creation (used by the estimator).
        static::updating(function (self $stage): void {
            if ($stage->isDirty('key')) {
                $stage->key = $stage->getOriginal('key');
            }
        });

        static::deleting(function (self $stage): bool {
            return ! (in_array($stage->key, self::SEEDED_KEYS, true) && $stage->isReferenced());
        });
    }
}
