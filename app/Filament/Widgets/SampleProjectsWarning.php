<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Enums\ContentStatus;
use App\Filament\Resources\Projects\ProjectResource;
use App\Filament\Widgets\Concerns\UsesDashboardPeriod;
use App\Models\Project;
use App\Support\Permissions as P;
use Filament\Widgets\Widget;

/**
 * Warning card while sample (stock-photo) projects exist (6.9, 16.4): they are labelled SAMPLE on the
 * site and noindex, but should be replaced with real projects before launch.
 */
class SampleProjectsWarning extends Widget
{
    use UsesDashboardPeriod;

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.sample-projects-warning';

    public static function canView(): bool
    {
        return self::userCan(P::key('update', 'Project')) && Project::query()->where('is_sample', true)->exists();
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        return $this->cached('samples', fn (): array => [
            'total' => Project::query()->where('is_sample', true)->count(),
            'live' => Project::query()->where('is_sample', true)->where('status', ContentStatus::Published->value)->count(),
            'url' => ProjectResource::getUrl('index'),
        ]);
    }
}
