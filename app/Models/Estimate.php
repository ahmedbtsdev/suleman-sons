<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\EstimateSource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Saved calculation (7.10). lead_id FK added in M8 (2026_11_14_230001).
/**
 * @property array<string, mixed>|null $breakdown
 * @property list<array<string, mixed>>|null $addons
 * @property array<string, mixed>|null $rooms
 */
class Estimate extends Model
{
    protected $table = 'estimates';

    protected $fillable = [
        'token', 'reference', 'lead_id', 'rate_version_id', 'source', 'project_package_id',
        'quality_tier_id', 'estimate_location_id', 'plot_mode', 'marla_count', 'sqft_per_marla', 'length_ft',
        'width_ft', 'plot_area_sqft', 'floors', 'existing_floors', 'covered_per_floor_sqft', 'mumty_sqft',
        'basement_sqft', 'total_covered_sqft', 'new_covered_sqft', 'footprint_sqft', 'rooms', 'roof_type',
        'addons', 'other_requirement', 'quality_note', 'priced', 'partial', 'unpriced_reason',
        'prices_visible', 'internal_total_min_pkr', 'internal_total_max_pkr', 'internal_per_sqft_min',
        'internal_per_sqft_max', 'breakdown', 'input', 'engine_version', 'pdf_path', 'emailed_at', 'ip_hash',
        'user_agent', 'utm', 'created_by',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'source' => EstimateSource::class,
            'marla_count' => 'decimal:2',
            'sqft_per_marla' => 'decimal:2',
            'length_ft' => 'decimal:2',
            'width_ft' => 'decimal:2',
            'plot_area_sqft' => 'decimal:2',
            'floors' => 'integer',
            'existing_floors' => 'integer',
            'covered_per_floor_sqft' => 'decimal:2',
            'mumty_sqft' => 'decimal:2',
            'basement_sqft' => 'decimal:2',
            'total_covered_sqft' => 'decimal:2',
            'new_covered_sqft' => 'decimal:2',
            'footprint_sqft' => 'decimal:2',
            'rooms' => 'array',
            'addons' => 'array',
            'priced' => 'boolean',
            'partial' => 'boolean',
            'prices_visible' => 'boolean',
            'internal_total_min_pkr' => 'integer',
            'internal_total_max_pkr' => 'integer',
            'internal_per_sqft_min' => 'integer',
            'internal_per_sqft_max' => 'integer',
            'breakdown' => 'array',
            'input' => 'array',
            'emailed_at' => 'datetime',
            'utm' => 'array',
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
     * @return BelongsTo<ProjectPackage, $this>
     */
    public function package(): BelongsTo
    {
        return $this->belongsTo(ProjectPackage::class, 'project_package_id');
    }

    /**
     * @return BelongsTo<QualityTier, $this>
     */
    public function tier(): BelongsTo
    {
        return $this->belongsTo(QualityTier::class, 'quality_tier_id');
    }

    /**
     * @return BelongsTo<EstimateLocation, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(EstimateLocation::class, 'estimate_location_id');
    }

    /**
     * M8 (track C): estimates.lead_id FK (set null), 7.10 linking.
     *
     * @return BelongsTo<Lead, $this>
     */
    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    /**
     * Track G (M9): quotations created from this estimate (7.10).
     *
     * @return HasMany<Quotation, $this>
     */
    public function quotations(): HasMany
    {
        return $this->hasMany(Quotation::class);
    }
}
