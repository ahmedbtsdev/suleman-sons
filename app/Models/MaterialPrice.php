<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

// Dated material price (7.7). Append-only; edits are logged corrections.
class MaterialPrice extends Model
{
    use LogsActivity;

    protected $table = 'material_prices';

    protected $fillable = [
        'material_id', 'estimate_location_id', 'price', 'effective_on', 'source_note', 'is_placeholder',
        'recorded_by',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'effective_on' => 'date',
            'is_placeholder' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontSubmitEmptyLogs()->useLogName('estimator');
    }

    /**
     * @return BelongsTo<Material, $this>
     */
    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    /**
     * @return BelongsTo<EstimateLocation, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(EstimateLocation::class, 'estimate_location_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
