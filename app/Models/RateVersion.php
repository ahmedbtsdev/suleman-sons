<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\RateVersionStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

// Effective-dated rate set (7.6). Only drafts are editable; see App\Services\Estimator\RateVersionService.
class RateVersion extends Model
{
    use LogsActivity;

    protected $table = 'rate_versions';

    protected $fillable = [
        'name', 'code', 'status', 'effective_from', 'effective_to', 'is_verified', 'verified_by',
        'verified_at', 'verification_note', 'is_placeholder', 'currency', 'contingency_pct', 'tax_enabled',
        'tax_pct', 'tax_label', 'rounding_step_pkr', 'per_sqft_rounding', 'min_spread_pct', 'storey_factors',
        'mumty_factor', 'material_indexing_enabled', 'index_cap', 'material_baseline', 'notes', 'created_by',
        'activated_by', 'activated_at',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'status' => RateVersionStatus::class,
            'effective_from' => 'date',
            'effective_to' => 'date',
            'is_verified' => 'boolean',
            'verified_at' => 'datetime',
            'is_placeholder' => 'boolean',
            'contingency_pct' => 'decimal:2',
            'tax_enabled' => 'boolean',
            'tax_pct' => 'decimal:2',
            'rounding_step_pkr' => 'integer',
            'per_sqft_rounding' => 'integer',
            'min_spread_pct' => 'decimal:2',
            'storey_factors' => 'array',
            'mumty_factor' => 'decimal:2',
            'material_indexing_enabled' => 'boolean',
            'index_cap' => 'decimal:2',
            'material_baseline' => 'array',
            'activated_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontSubmitEmptyLogs()->useLogName('estimator');
    }

    /**
     * @return HasMany<RateLine, $this>
     */
    public function rateLines(): HasMany
    {
        return $this->hasMany(RateLine::class);
    }

    /**
     * @return HasMany<AddonRate, $this>
     */
    public function addonRates(): HasMany
    {
        return $this->hasMany(AddonRate::class);
    }

    /**
     * @return HasMany<StageMaterialWeight, $this>
     */
    public function materialWeights(): HasMany
    {
        return $this->hasMany(StageMaterialWeight::class);
    }

    /**
     * @return HasMany<MaterialCoefficient, $this>
     */
    public function materialCoefficients(): HasMany
    {
        return $this->hasMany(MaterialCoefficient::class);
    }

    /**
     * @return HasMany<Estimate, $this>
     */
    public function estimates(): HasMany
    {
        return $this->hasMany(Estimate::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function activator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'activated_by');
    }

    public function isEditable(): bool
    {
        return $this->status === RateVersionStatus::Draft;
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('status', RateVersionStatus::Active->value);
    }
}
