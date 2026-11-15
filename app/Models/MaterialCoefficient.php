<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Optional material quantity coefficients (7.2). Feature is off until the client supplies data.
class MaterialCoefficient extends Model
{
    protected $table = 'material_coefficients';

    protected $fillable = [
        'rate_version_id', 'construction_stage_id', 'quality_tier_id', 'material_id', 'qty_per_sqft',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'qty_per_sqft' => 'decimal:4',
        ];
    }

    /**
     * @return BelongsTo<RateVersion, $this>
     */
    public function rateVersion(): BelongsTo
    {
        return $this->belongsTo(RateVersion::class);
    }

    /**
     * @return BelongsTo<Material, $this>
     */
    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }
}
