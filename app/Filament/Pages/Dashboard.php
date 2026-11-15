<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Widgets;
use App\Support\Dashboard\Period;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\Widget;

/**
 * BACKEND-PLAN 11: the dashboard. The period filter applies to every widget; each widget decides its
 * own visibility from the permission matrix (5.2).
 */
class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

    public function filtersForm(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('period')
                ->label('Period')
                ->options(Period::OPTIONS)
                ->default(Period::DEFAULT)
                ->selectablePlaceholder(false)
                ->live(),
            DatePicker::make('from')
                ->label('From')
                ->native(false)
                ->maxDate(now())
                ->visible(fn (Get $get): bool => $get('period') === 'custom'),
            DatePicker::make('to')
                ->label('To')
                ->native(false)
                ->maxDate(now())
                ->visible(fn (Get $get): bool => $get('period') === 'custom'),
        ]);
    }

    /** @return list<class-string<Widget>> */
    public function getWidgets(): array
    {
        return [
            Widgets\LaunchChecklistWidget::class,
            Widgets\SampleProjectsWarning::class,
            Widgets\LeadStatsOverview::class,
            Widgets\LeadsByStatusChart::class,
            Widgets\LeadsBySourceChart::class,
            Widgets\LeadsOverTimeChart::class,
            Widgets\FunnelWidget::class, // Phase 2 (track I)
            Widgets\FollowUpsDueTodayTable::class,
            Widgets\RecentLeadsTable::class,
            Widgets\EstimatorStatsOverview::class,
            Widgets\TrackingStatsOverview::class,
            Widgets\TopRequestedChart::class, // Phase 2 (track I)
            Widgets\MaterialPriceWatch::class, // Phase 2 (track I)
            // 10.8 alt audit (track H): the count is now part of SeoHealthWidget (track I), so the
            // stand-alone ImagesMissingAltWidget is no longer listed here (the class is kept).
            Widgets\SeoHealthWidget::class, // Phase 2 (track I)
            Widgets\RecentActivityTable::class, // Phase 2 (track I)
            Widgets\SystemHealthWidget::class,
            AccountWidget::class,
        ];
    }
}
