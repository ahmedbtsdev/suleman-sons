<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\RateUnit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

// Stage rate for (version, stage, tier) (7.2).
class RateLine extends Model
{
    use LogsActivity;

    protected $table = 'rate_lines';

    protected $fillable = [
        'rate_version_id', 'construction_stage_id', 'quality_tier_id', 'unit', 'rate_min', 'rate_max',
        'notes',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'unit' => RateUnit::class,
            'rate_min' => 'decimal:2',
            'rate_max' => 'decimal:2',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontSubmitEmptyLogs()->useLogName('estimator');
    }

    /**
     * @return BelongsTo<RateVersion, $this>
     */
    public function rateVersion(): BelongsTo
    {
        return $this->belongsTo(RateVersion::class);
    }

    /**
     * @return BelongsTo<ConstructionStage, $this>
     */
    public function stage(): BelongsTo
    {
        return $this->belongsTo(ConstructionStage::class, 'construction_stage_id');
    }

    /**
     * @return BelongsTo<QualityTier, $this>
     */
    public function tier(): BelongsTo
    {
        return $this->belongsTo(QualityTier::class, 'quality_tier_id');
    }
}
