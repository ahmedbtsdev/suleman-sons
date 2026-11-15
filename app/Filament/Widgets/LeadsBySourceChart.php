<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Enums\LeadSource;
use App\Filament\Widgets\Concerns\UsesDashboardPeriod;
use App\Services\Dashboard\LeadKpis;
use App\Support\Dashboard\ChartPalette;
use App\Support\Permissions as P;
use Filament\Widgets\ChartWidget;

/** BACKEND-PLAN 11: leads per source for the period. */
class LeadsBySourceChart extends ChartWidget
{
    use UsesDashboardPeriod;

    protected static ?int $sort = 21;

    protected ?string $pollingInterval = null;

    protected ?string $maxHeight = '260px';

    public static function canView(): bool
    {
        return self::userCan(P::key('viewAny', 'Lead'));
    }

    public function getHeading(): string
    {
        return 'Leads by source · '.$this->period()->label();
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $period = $this->period();
        $counts = $this->cached('by-source', fn (): array => (new LeadKpis(self::currentUser()))->bySource($period));

        return [
            'datasets' => [[
                'label' => 'Leads',
                'data' => array_values($counts),
                'backgroundColor' => ChartPalette::take(count($counts)),
                'borderWidth' => 0,
            ]],
            'labels' => array_map(fn (string $s): string => LeadSource::from($s)->getLabel(), array_keys($counts)),
        ];
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => ['legend' => ['display' => false]],
            'scales' => ['y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]],
        ];
    }
}
