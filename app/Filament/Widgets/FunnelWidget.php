<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\UsesDashboardPeriod;
use App\Services\Dashboard\LeadFunnel;
use App\Support\Permissions as P;
use Filament\Widgets\Widget;

/**
 * BACKEND-PLAN 11: new → contacted → site_visit → quoted → won for the leads created in the period
 * (from lead_status_history). Cached 60 s per user and period.
 */
class FunnelWidget extends Widget
{
    use UsesDashboardPeriod;

    protected static ?int $sort = 23;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.funnel';

    public static function canView(): bool
    {
        return self::userCan(P::key('viewAny', 'Lead'));
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $period = $this->period();

        return [
            'stages' => $this->cached('funnel', fn (): array => (new LeadFunnel(self::currentUser()))->stages($period)),
            'periodLabel' => $period->label(),
        ];
    }
}
