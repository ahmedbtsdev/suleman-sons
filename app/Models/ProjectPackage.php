<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PriceMode;
use App\Enums\StageDisplay;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Translatable\HasTranslations;

// Estimator package / project type (7.2, 7.3).
class ProjectPackage extends Model
{
    use HasTranslations, LogsActivity;

    protected $table = 'project_packages';

    protected $fillable = [
        'key', 'name', 'enquiry_type', 'construction_type_label', 'price_mode', 'rate_multiplier',
        'excludes_foundation', 'finishing_display', 'grey_display', 'sort', 'is_active',
    ];

    /** @var list<string> */
    public array $translatable = ['name'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'price_mode' => PriceMode::class,
            'rate_multiplier' => 'decimal:4',
            'excludes_foundation' => 'boolean',
            'finishing_display' => StageDisplay::class,
            'grey_display' => StageDisplay::class,
            'sort' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontSubmitEmptyLogs()->useLogName('estimator');
    }

    /**
     * @return BelongsToMany<ConstructionStage, $this>
     */
    public function stages(): BelongsToMany
    {
        return $this->belongsToMany(ConstructionStage::class, 'package_stage')->orderBy('sort');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
