<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Enums\LeadStatus;
use App\Filament\Widgets\Concerns\UsesDashboardPeriod;
use App\Services\Dashboard\LeadKpis;
use App\Support\Dashboard\ChartPalette;
use App\Support\Permissions as P;
use Filament\Widgets\ChartWidget;

/** BACKEND-PLAN 11: current open lead counts by status (not period-bound). */
class LeadsByStatusChart extends ChartWidget
{
    use UsesDashboardPeriod;

    protected static ?int $sort = 20;

    protected ?string $heading = 'Open leads by status';

    protected ?string $pollingInterval = null;

    protected ?string $maxHeight = '260px';

    public static function canView(): bool
    {
        return self::userCan(P::key('viewAny', 'Lead'));
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getData(): array
    {
        $counts = $this->cached('by-status', fn (): array => (new LeadKpis(self::currentUser()))->openByStatus());
        $labels = array_map(fn (string $s): string => LeadStatus::from($s)->getLabel(), array_keys($counts));

        return [
            'datasets' => [[
                'label' => 'Open leads',
                'data' => array_values($counts),
                'backgroundColor' => ChartPalette::take(count($counts)),
                'borderWidth' => 0,
            ]],
            'labels' => $labels,
        ];
    }

    protected function getOptions(): array
    {
        return ['scales' => ['x' => ['display' => false], 'y' => ['display' => false]]];
    }
}
