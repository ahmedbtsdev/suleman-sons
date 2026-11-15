<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Filament\Pages\SeoOverview;
use App\Filament\Resources\MediaAssets\MediaAssetResource;
use App\Filament\Resources\NotFoundLogs\NotFoundLogResource;
use App\Filament\Widgets\Concerns\UsesDashboardPeriod;
use App\Services\Dashboard\SeoHealth;
use App\Support\Permissions as P;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * BACKEND-PLAN 11: average SEO score · images missing alt · 404s (open paths seen in the period, top 5)
 * · records set to noindex. "Content/SEO health" row of 5.2: super_admin, admin, content_editor and
 * viewer (ViewAny:SeoMeta), never sales. Cached 60 s per user and period.
 */
class SeoHealthWidget extends StatsOverviewWidget
{
    use UsesDashboardPeriod;

    protected static ?int $sort = 44;

    protected ?string $pollingInterval = null;

    public static function canView(): bool
    {
        return self::userCan(P::key('viewAny', 'SeoMeta'));
    }

    protected function getHeading(): ?string
    {
        return 'SEO health · '.$this->period()->label();
    }

    /** @return list<Stat> */
    protected function getStats(): array
    {
        $period = $this->period();
        $d = $this->cached('seo', fn (): array => (new SeoHealth)->summary($period));

        $top = collect($d['not_found_top'])->map(fn (array $r): string => $r['path'].' ('.$r['hits'].')')->implode(' · ');
        $score = Stat::make('Average SEO score', $d['avg_score'] === null ? '–' : $d['avg_score'].' / 100')
            ->description($d['audited'] === 0 ? 'Not audited yet: run "Re-audit all"' : $d['audited'].' audited record(s)')
            ->color($d['avg_score'] === null ? 'gray' : ($d['avg_score'] >= 80 ? 'success' : ($d['avg_score'] >= 50 ? 'warning' : 'danger')));
        if (self::userCan(P::page('SeoOverview'))) {
            $score->url(SeoOverview::getUrl());
        }

        $notFound = Stat::make('404s (open)', number_format($d['not_found']))
            ->description($top === '' ? 'No unresolved 404s in the period' : 'Top: '.$top)
            ->color($d['not_found'] === 0 ? 'success' : 'warning');
        if (self::userCan(P::key('viewAny', 'NotFoundLog'))) {
            $notFound->url(NotFoundLogResource::getUrl());
        }

        $missing = Stat::make('Images missing alt', number_format($d['missing_alt']))
            ->description($d['missing_alt'] === 0 ? 'Every image has alt text or is decorative' : 'Add alt text or mark them decorative')
            ->color($d['missing_alt'] === 0 ? 'success' : 'warning');
        if (self::userCan(P::key('viewAny', 'MediaAsset'))) {
            $missing->url(MediaAssetResource::getUrl('index', ['filters' => ['missing_alt' => ['isActive' => true]]]));
        }

        return [
            $score,
            $missing,
            $notFound,
            Stat::make('Pages set to noindex', number_format($d['noindex']))
                ->description($d['indexing_allowed'] ? 'Per-record robots setting' : 'Indexing is switched off site-wide (launch setting)')
                ->color($d['indexing_allowed'] ? 'gray' : 'warning'),
        ];
    }
}
