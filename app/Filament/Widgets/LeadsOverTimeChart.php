<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Enums\LeadSource;
use App\Filament\Widgets\Concerns\UsesDashboardPeriod;
use App\Services\Dashboard\LeadKpis;
use App\Support\Dashboard\ChartPalette;
use App\Support\Permissions as P;
use Filament\Widgets\ChartWidget;

/** BACKEND-PLAN 11: leads per day/week/month (auto bucket) for the period, stacked by source. */
class LeadsOverTimeChart extends ChartWidget
{
    use UsesDashboardPeriod;

    protected static ?int $sort = 22;

    protected int|string|array $columnSpan = 'full';

    protected ?string $pollingInterval = null;

    protected ?string $maxHeight = '300px';

    public static function canView(): bool
    {
        return self::userCan(P::key('viewAny', 'Lead'));
    }

    public function getHeading(): string
    {
        return 'Leads over time (per '.$this->period()->bucket().') · '.$this->period()->label();
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        $period = $this->period();
        $data = $this->cached('over-time', fn (): array => (new LeadKpis(self::currentUser()))->overTime($period));

        $datasets = [];
        $i = 0;
        foreach ($data['series'] as $source => $values) {
            $color = ChartPalette::color($i++);
            $datasets[] = [
                'label' => LeadSource::from($source)->getLabel(),
                'data' => $values,
                'borderColor' => $color,
                'backgroundColor' => $color,
                'fill' => true,
                'tension' => 0.2,
            ];
        }

        return ['datasets' => $datasets, 'labels' => $data['buckets']];
    }

    protected function getOptions(): array
    {
        return [
            'scales' => [
                'x' => ['stacked' => true],
                'y' => ['stacked' => true, 'beginAtZero' => true, 'ticks' => ['precision' => 0]],
            ],
        ];
    }
}
