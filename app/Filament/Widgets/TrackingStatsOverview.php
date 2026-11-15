<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\UsesDashboardPeriod;
use App\Services\Dashboard\EstimatorKpis;
use App\Support\Permissions as P;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** BACKEND-PLAN 11: WhatsApp clicks · phone clicks · estimator started/completed · assistant completed. */
class TrackingStatsOverview extends StatsOverviewWidget
{
    use UsesDashboardPeriod;

    protected static ?int $sort = 41;

    protected ?string $pollingInterval = null;

    public static function canView(): bool
    {
        return self::userCan(P::key('viewAny', 'TrackingEvent'));
    }

    protected function getHeading(): ?string
    {
        return 'Site tracking · '.$this->period()->label();
    }

    protected function getStats(): array
    {
        $period = $this->period();
        $d = $this->cached('stats', fn (): array => (new EstimatorKpis)->tracking($period));

        return [
            Stat::make('WhatsApp clicks', number_format($d['whatsapp'])),
            Stat::make('Phone clicks', number_format($d['phone'])),
            Stat::make('Estimator started / completed', number_format($d['started']).' / '.number_format($d['completed']))
                ->description($d['completion'] === null ? 'No starts in the period' : $d['completion'].'% completion'),
            Stat::make('Assistant completed', number_format($d['assistant'])),
        ];
    }
}
