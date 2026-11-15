<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Daily estimate roll-up (7.10) so pruning never changes historic KPIs.
class EstimateDailyStat extends Model
{
    protected $table = 'estimate_daily_stats';

    protected $fillable = [
        'stat_date', 'project_package_id', 'quality_tier_id', 'estimates_count', 'linked_count',
        'priced_count', 'sum_total_covered_sqft', 'sum_plot_area_sqft', 'sum_internal_min_pkr',
        'sum_internal_max_pkr',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'stat_date' => 'date',
            'estimates_count' => 'integer',
            'linked_count' => 'integer',
            'priced_count' => 'integer',
            'sum_total_covered_sqft' => 'decimal:2',
            'sum_plot_area_sqft' => 'decimal:2',
            'sum_internal_min_pkr' => 'integer',
            'sum_internal_max_pkr' => 'integer',
        ];
    }
}
