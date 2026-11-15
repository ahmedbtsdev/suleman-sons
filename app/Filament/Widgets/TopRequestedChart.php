<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\UsesDashboardPeriod;
use App\Services\Dashboard\EstimatorDemand;
use App\Support\Dashboard\ChartPalette;
use App\Support\Permissions as P;
use Filament\Widgets\ChartWidget;

/**
 * BACKEND-PLAN 11: top project types · plot sizes (bucketed) · quality tiers · add-ons requested in the
 * estimator during the period. The tabs are the chart filter. Cached 60 s per user, period and tab.
 */
class TopRequestedChart extends ChartWidget
{
    use UsesDashboardPeriod;

    protected static ?int $sort = 42;

    protected ?string $pollingInterval = null;

    protected ?string $maxHeight = '280px';

    public ?string $filter = 'packages';

    public static function canView(): bool
    {
        return self::userCan(P::key('viewAny', 'Estimate'));
    }

    public function getHeading(): string
    {
        return 'Top requested · '.$this->period()->label();
    }

    protected function getFilters(): ?array
    {
        return EstimatorDemand::TABS;
    }

    protected function getType(): string
    {
        return 'bar';
    }

    /** @return array<string, int> */
    public function counts(): array
    {
        $tab = array_key_exists((string) $this->filter, EstimatorDemand::TABS) ? (string) $this->filter : 'packages';
        $period = $this->period();

        return $this->cached('top:'.$tab, fn (): array => (new EstimatorDemand)->top($tab, $period));
    }

    protected function getData(): array
    {
        $counts = $this->counts();

        return [
            'datasets' => [[
                'label' => 'Estimates',
                'data' => array_values($counts),
                'backgroundColor' => ChartPalette::take(max(1, count($counts))),
                'borderWidth' => 0,
            ]],
            'labels' => array_map('strval', array_keys($counts)),
        ];
    }

    protected function getOptions(): array
    {
        return [
            'indexAxis' => 'y',
            'plugins' => ['legend' => ['display' => false]],
            'scales' => ['x' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]],
        ];
    }
}
