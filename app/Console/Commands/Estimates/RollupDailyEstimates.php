<?php

declare(strict_types=1);

namespace App\Console\Commands\Estimates;

use App\Enums\EstimateSource;
use App\Models\Estimate;
use App\Models\EstimateDailyStat;
use App\Services\Estimator\EstimateStats;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

/**
 * 7.10 estimates:rollup-daily (04:50, before the 05:00 prune): one estimate_daily_stats row per
 * (date, package, tier) for yesterday, for every day not rolled up yet, and again for the last 30 days
 * (so later lead links are counted). admin_test estimates are excluded.
 */
class RollupDailyEstimates extends Command
{
    protected $signature = 'estimates:rollup-daily';

    protected $description = 'Roll up estimates into estimate_daily_stats (before estimates:prune-orphans).';

    public function handle(): int
    {
        $today = CarbonImmutable::now((string) config('app.timezone'))->startOfDay();
        $recentFrom = $today->subDays(EstimateStats::LIVE_DAYS);

        $daysWithEstimates = Estimate::query()
            ->where('source', '!=', EstimateSource::AdminTest->value)
            ->where('created_at', '<', $today)
            ->selectRaw('DATE(created_at) d')->distinct()->pluck('d')
            ->map(fn ($d): string => (string) $d);

        $rolled = EstimateDailyStat::query()->selectRaw('DATE(stat_date) d')->distinct()->pluck('d')
            ->map(fn ($d): string => (string) $d)->flip();

        $days = $daysWithEstimates
            ->filter(fn (string $d): bool => ! $rolled->has($d) || $d >= $recentFrom->toDateString())
            ->sort()->values();

        $rows = 0;
        foreach ($days as $day) {
            $rows += EstimateStats::rollUpDay($day);
        }

        $this->info("Rolled up {$days->count()} day(s), {$rows} row(s).");

        return self::SUCCESS;
    }
}
