<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Translatable\HasTranslations;

// Estimate location (7.2). A null multiplier means "on request" (7.5 step 4).
class EstimateLocation extends Model
{
    use HasTranslations, LogsActivity;

    protected $table = 'estimate_locations';

    protected $fillable = [
        'city', 'area', 'label', 'multiplier', 'travel_min_pkr', 'travel_max_pkr', 'is_serviceable', 'sort',
        'is_active',
    ];

    /** @var list<string> */
    public array $translatable = ['label'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'multiplier' => 'decimal:4',
            'travel_min_pkr' => 'integer',
            'travel_max_pkr' => 'integer',
            'is_serviceable' => 'boolean',
            'sort' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontSubmitEmptyLogs()->useLogName('estimator');
    }
}
