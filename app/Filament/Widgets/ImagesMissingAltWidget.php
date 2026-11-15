<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Filament\Resources\MediaAssets\MediaAssetResource;
use App\Filament\Widgets\Concerns\UsesDashboardPeriod;
use App\Models\MediaAsset;
use App\Support\Permissions as P;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * 10.8 alt-audit widget: "Images missing alt: N" (content/SEO health row of 5.2: super_admin, admin,
 * content_editor and viewer; not sales). Links to the media library's missing-alt filter.
 */
class ImagesMissingAltWidget extends StatsOverviewWidget
{
    use UsesDashboardPeriod;

    protected static ?int $sort = 40;

    public static function canView(): bool
    {
        return self::userCan(P::key('viewAny', 'SeoMeta'));
    }

    /** @return list<Stat> */
    protected function getStats(): array
    {
        $count = (int) $this->cached('missing-alt', fn (): int => MediaAsset::query()->missingAlt()->count());

        return [
            Stat::make('Images missing alt', (string) $count)
                ->description($count === 0 ? 'Every image has alt text or is decorative' : 'Add alt text or mark them decorative')
                ->color($count === 0 ? 'success' : 'warning')
                ->url(MediaAssetResource::getUrl('index', ['filters' => ['missing_alt' => ['isActive' => true]]])),
        ];
    }
}
