<?php

declare(strict_types=1);

namespace App\Services\Dashboard;

use App\Enums\EstimateSource;
use App\Models\Estimate;
use App\Models\ProjectPackage;
use App\Models\QualityTier;
use App\Support\Dashboard\Period;
use Illuminate\Database\Eloquent\Builder;

/**
 * BACKEND-PLAN 11 TopRequestedChart: what visitors ask the estimator for in the period. Top project
 * types (packages), plot sizes (bucketed 3/5/7/10 marla, 1 kanal, other), quality tiers and add-ons.
 * admin_test estimates are excluded. Only live estimate rows carry these details, so days already
 * pruned by estimates:prune-orphans (unlinked, older than 30 days) are not part of it.
 */
final class EstimatorDemand
{
    public const TABS = [
        'packages' => 'Project types',
        'plots' => 'Plot sizes',
        'tiers' => 'Quality tiers',
        'addons' => 'Add-ons',
    ];

    public const PLOT_BUCKETS = ['3 marla', '5 marla', '7 marla', '10 marla', '1 kanal', 'Other'];

    public const LIMIT = 8;

    /** @return array<string, int> label => count, most requested first */
    public function top(string $tab, Period $period): array
    {
        return match ($tab) {
            'plots' => $this->plots($period),
            'tiers' => $this->byForeignKey('quality_tier_id', $period, fn (array $ids): array => QualityTier::query()->whereKey($ids)->get()
                ->mapWithKeys(fn (QualityTier $t): array => [$t->id => (string) $t->getTranslation('name', 'en')])->all()),
            'addons' => $this->addons($period),
            default => $this->byForeignKey('project_package_id', $period, fn (array $ids): array => ProjectPackage::query()->whereKey($ids)->get()
                ->mapWithKeys(fn (ProjectPackage $p): array => [$p->id => (string) $p->getTranslation('name', 'en')])->all()),
        };
    }

    /** @return Builder<Estimate> */
    private function base(Period $period): Builder
    {
        return Estimate::query()
            ->where('source', '!=', EstimateSource::AdminTest->value)
            ->whereBetween('created_at', [$period->from, $period->to]);
    }

    /**
     * @param  callable(list<int>): array<int, string>  $names
     * @return array<string, int>
     */
    private function byForeignKey(string $column, Period $period, callable $names): array
    {
        $counts = $this->base($period)
            ->whereNotNull($column)
            ->groupBy($column)
            ->selectRaw("{$column} k, COUNT(*) c")
            ->orderByDesc('c')
            ->limit(self::LIMIT)
            ->toBase()
            ->pluck('c', 'k');

        $labels = $names(array_map('intval', $counts->keys()->all()));
        $out = [];
        foreach ($counts as $id => $count) {
            $out[$labels[(int) $id] ?? '#'.$id] = (int) $count;
        }

        return $out;
    }

    /** @return array<string, int> */
    private function plots(Period $period): array
    {
        $case = "CASE WHEN marla_count = 3 THEN '3 marla' WHEN marla_count = 5 THEN '5 marla' WHEN marla_count = 7 THEN '7 marla'"
            ." WHEN marla_count = 10 THEN '10 marla' WHEN marla_count = 20 THEN '1 kanal' ELSE 'Other' END";

        $counts = $this->base($period)
            ->groupByRaw($case)
            ->selectRaw("{$case} b, COUNT(*) c")
            ->toBase()
            ->pluck('c', 'b');

        $out = [];
        foreach (self::PLOT_BUCKETS as $bucket) {
            if (isset($counts[$bucket])) {
                $out[$bucket] = (int) $counts[$bucket];
            }
        }
        arsort($out);

        return $out;
    }

    /**
     * Add-ons are a JSON list per estimate (MariaDB 10.4 has no JSON_TABLE), so they are counted in PHP
     * from the selected column only.
     *
     * @return array<string, int>
     */
    private function addons(Period $period): array
    {
        $counts = [];
        $names = [];
        $this->base($period)->select(['id', 'addons'])->orderBy('id')->chunk(500, function ($rows) use (&$counts, &$names): void {
            foreach ($rows as $row) {
                foreach ((array) $row->addons as $line) {
                    $key = (string) ($line['key'] ?? '');
                    if ($key === '') {
                        continue;
                    }
                    $counts[$key] = ($counts[$key] ?? 0) + 1;
                    $names[$key] ??= (string) ($line['name'] ?? $key);
                }
            }
        });

        arsort($counts);
        $out = [];
        foreach (array_slice($counts, 0, self::LIMIT, true) as $key => $count) {
            $out[$names[$key]] = $count;
        }

        return $out;
    }
}
