<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AddonPricingType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

// Add-on rate per version and (optional) tier (7.2). A null rate_min means "Assessed on site".
class AddonRate extends Model
{
    use LogsActivity;

    protected $table = 'addon_rates';

    protected $fillable = [
        'rate_version_id', 'addon_id', 'quality_tier_id', 'pricing_type', 'rate_min', 'rate_max',
        'applies_location', 'included_in_packages', 'notes',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'pricing_type' => AddonPricingType::class,
            'rate_min' => 'decimal:2',
            'rate_max' => 'decimal:2',
            'applies_location' => 'boolean',
            'included_in_packages' => 'array',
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
     * @return BelongsTo<Addon, $this>
     */
    public function addon(): BelongsTo
    {
        return $this->belongsTo(Addon::class);
    }

    /**
     * @return BelongsTo<QualityTier, $this>
     */
    public function tier(): BelongsTo
    {
        return $this->belongsTo(QualityTier::class, 'quality_tier_id');
    }
}
