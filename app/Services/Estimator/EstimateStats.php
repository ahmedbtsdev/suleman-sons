<?php

declare(strict_types=1);

namespace App\Services\Estimator;

use App\Enums\EstimateSource;
use App\Models\Estimate;
use App\Models\EstimateDailyStat;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * 7.10 estimate KPIs that survive pruning: days older than 30 come from estimate_daily_stats, the
 * recent part from live estimates rows (admin_test excluded). Used by the roll-up / prune commands and
 * by the M13 EstimatorStatsOverview / TopRequestedChart widgets.
 */
final class EstimateStats
{
    public const LIVE_DAYS = 30;

    public static function liveFrom(): CarbonImmutable
    {
        return CarbonImmutable::now((string) config('app.timezone'))->startOfDay()->subDays(self::LIVE_DAYS);
    }

    /**
     * @return array{estimates: int, linked: int, priced: int}
     */
    public static function summary(CarbonInterface $from, CarbonInterface $to): array
    {
        $from = CarbonImmutable::parse($from)->startOfDay();
        $to = CarbonImmutable::parse($to)->endOfDay();
        $split = self::liveFrom();

        $out = ['estimates' => 0, 'linked' => 0, 'priced' => 0];

        if ($from->lt($split)) {
            $rolled = EstimateDailyStat::query()
                ->whereBetween('stat_date', [$from->toDateString(), min($to, $split->subDay())->toDateString()])
                ->selectRaw('COALESCE(SUM(estimates_count),0) e, COALESCE(SUM(linked_count),0) l, COALESCE(SUM(priced_count),0) p')
                ->first();
            $out['estimates'] += (int) $rolled?->e;
            $out['linked'] += (int) $rolled?->l;
            $out['priced'] += (int) $rolled?->p;
        }

        if ($to->gte($split)) {
            $live = Estimate::query()
                ->where('source', '!=', EstimateSource::AdminTest->value)
                ->whereBetween('created_at', [max($from, $split), $to])
                ->selectRaw('COUNT(*) e, COALESCE(SUM(lead_id IS NOT NULL),0) l, COALESCE(SUM(priced),0) p')
                ->first();
            $out['estimates'] += (int) $live?->e;
            $out['linked'] += (int) $live?->l;
            $out['priced'] += (int) $live?->p;
        }

        return $out;
    }

    /** Rebuilds the estimate_daily_stats rows of one day from the live estimates. Returns the rows written. */
    public static function rollUpDay(string $date): int
    {
        return DB::transaction(function () use ($date): int {
            $groups = Estimate::query()
                ->where('source', '!=', EstimateSource::AdminTest->value)
                ->whereDate('created_at', $date)
                ->groupBy('project_package_id', 'quality_tier_id')
                ->selectRaw('project_package_id, quality_tier_id, COUNT(*) estimates_count,
                    SUM(lead_id IS NOT NULL) linked_count, SUM(priced) priced_count,
                    COALESCE(SUM(total_covered_sqft),0) sum_total_covered_sqft, COALESCE(SUM(plot_area_sqft),0) sum_plot_area_sqft,
                    COALESCE(SUM(internal_total_min_pkr),0) sum_internal_min_pkr, COALESCE(SUM(internal_total_max_pkr),0) sum_internal_max_pkr')
                ->get();

            // Rows are looked up per day rather than upserted: NULL package/tier keys are distinct in MySQL unique indexes.
            if ($groups->isEmpty()) {
                // Keep the existing roll-up when the live rows are already pruned (never lose history).
                return 0;
            }

            EstimateDailyStat::query()->whereDate('stat_date', $date)->delete();
            $now = now();
            foreach ($groups as $g) {
                EstimateDailyStat::query()->insert([
                    'stat_date' => $date,
                    'project_package_id' => $g->project_package_id,
                    'quality_tier_id' => $g->quality_tier_id,
                    'estimates_count' => (int) $g->estimates_count,
                    'linked_count' => (int) $g->linked_count,
                    'priced_count' => (int) $g->priced_count,
                    'sum_total_covered_sqft' => (string) $g->sum_total_covered_sqft,
                    'sum_plot_area_sqft' => (string) $g->sum_plot_area_sqft,
                    'sum_internal_min_pkr' => (int) $g->sum_internal_min_pkr,
                    'sum_internal_max_pkr' => (int) $g->sum_internal_max_pkr,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            return $groups->count();
        });
    }
}
