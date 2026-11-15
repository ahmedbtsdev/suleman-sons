<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\UsesDashboardPeriod;
use App\Services\Dashboard\EstimatorKpis;
use App\Support\Permissions as P;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * BACKEND-PLAN 11: estimates calculated · estimates → lead conversion · average internal range
 * (PLACEHOLDER badge while the active rate version is unverified) · median total covered area.
 */
class EstimatorStatsOverview extends StatsOverviewWidget
{
    use UsesDashboardPeriod;

    protected static ?int $sort = 40;

    protected ?string $pollingInterval = null;

    public static function canView(): bool
    {
        return self::userCan(P::key('viewAny', 'Estimate'));
    }

    protected function getHeading(): ?string
    {
        return 'Estimator · '.$this->period()->label();
    }

    protected function getStats(): array
    {
        $period = $this->period();
        $d = $this->cached('stats', fn (): array => (new EstimatorKpis)->summary($period));

        $range = $d['avg_min'] === null ? '–' : number_format($d['avg_min']).' – '.number_format((int) $d['avg_max']);

        return [
            Stat::make('Estimates calculated', number_format($d['estimates']))
                ->description(number_format($d['priced']).' priced (admin tests excluded)'),
            Stat::make('Estimate → lead', $d['conversion'] === null ? '–' : $d['conversion'].'%')
                ->description(number_format($d['linked']).' linked to a lead'),
            Stat::make('Average internal range (PKR)', $range)
                ->description($d['placeholder'] ? 'PLACEHOLDER rates, not client-verified' : 'Mean of min · mean of max')
                ->color($d['placeholder'] ? 'danger' : 'gray'),
            Stat::make('Median covered area', $d['median_sqft'] === null ? '–' : number_format($d['median_sqft']).' sq ft')
                ->description('Total covered area'),
        ];
    }
}
