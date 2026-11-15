<?php

declare(strict_types=1);

namespace App\Console\Commands\Estimates;

use App\Enums\EstimateSource;
use App\Models\Estimate;
use App\Models\EstimateDailyStat;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * 7.10 / 15.5 estimates:prune-orphans (05:00): deletes estimates not linked to a lead, never emailed
 * and older than 30 days. Public/staff estimates of a day that is not rolled up yet are skipped, so
 * historic KPIs never change. admin_test rows are not in the KPIs and are pruned on age alone.
 */
class PruneOrphanEstimates extends Command
{
    protected $signature = 'estimates:prune-orphans {--days=30}';

    protected $description = 'Delete unlinked, never-emailed estimates older than N days (rolled-up days only).';

    public function handle(): int
    {
        $cutoff = now()->subDays(max(1, (int) $this->option('days')));
        $rolledDays = EstimateDailyStat::query()->selectRaw('DATE(stat_date) d')->distinct()->pluck('d')
            ->map(fn ($d): string => (string) $d)->all();

        $base = Estimate::query()->whereNull('lead_id')->whereNull('emailed_at')->where('created_at', '<', $cutoff);

        $tests = (clone $base)->where('source', EstimateSource::AdminTest->value)->delete();
        $kpi = (clone $base)->where('source', '!=', EstimateSource::AdminTest->value)
            ->where(fn ($q) => $rolledDays === [] ? $q->whereRaw('1 = 0') : $q->whereIn(DB::raw('DATE(created_at)'), $rolledDays))
            ->delete();

        $this->info("Pruned {$kpi} estimate(s) and {$tests} admin test estimate(s).");

        return self::SUCCESS;
    }
}
