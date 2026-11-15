<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\UsesDashboardPeriod;
use App\Services\Dashboard\LeadKpis;
use App\Support\Permissions as P;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** BACKEND-PLAN 11: new leads (trend vs previous period), open leads, conversion, median first response, won value. */
class LeadStatsOverview extends StatsOverviewWidget
{
    use UsesDashboardPeriod;

    protected static ?int $sort = 10;

    protected ?string $pollingInterval = null;

    public static function canView(): bool
    {
        return self::userCan(P::key('viewAny', 'Lead'));
    }

    protected function getHeading(): ?string
    {
        return 'Leads · '.$this->period()->label();
    }

    protected function getStats(): array
    {
        $period = $this->period();
        $data = $this->cached('stats', function () use ($period): array {
            $kpis = new LeadKpis(self::currentUser());

            return [
                'new' => $kpis->newLeads($period),
                'previous' => $kpis->newLeads($period->previous()),
                'daily' => $kpis->dailyNew($period),
                'open' => $kpis->openLeads(),
                'conversion' => $kpis->conversionRate($period),
                'median' => $kpis->medianFirstResponseSeconds($period),
                'won' => $kpis->wonValue($period),
            ];
        });

        $delta = $data['new'] - $data['previous'];
        $trend = $data['previous'] === 0
            ? ($data['new'] === 0 ? 'No change vs previous period' : 'New vs an empty previous period')
            : sprintf('%+d%% vs previous period', (int) round($delta * 100 / $data['previous']));

        return [
            Stat::make('New leads', number_format($data['new']))
                ->description($trend)
                ->descriptionIcon($delta >= 0 ? Heroicon::ArrowTrendingUp : Heroicon::ArrowTrendingDown)
                ->color($delta >= 0 ? 'success' : 'danger')
                ->chart(array_map('floatval', $data['daily'])),
            Stat::make('Open leads', number_format($data['open']))->description('All open statuses, any age'),
            Stat::make('Conversion rate', $data['conversion'] === null ? '–' : $data['conversion'].'%')
                ->description('Won / (won + lost), closed in the period'),
            Stat::make('Median first response', LeadKpis::humanDuration($data['median']))
                ->description('Created → first contacted (24 h clock)'),
            Stat::make('Won value', 'PKR '.number_format($data['won']))->description('Leads won in the period'),
        ];
    }
}
