<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Jobs\AuditSeo;
use App\Models\MaterialGuide;
use App\Models\MediaAsset;
use App\Models\Page as PageModel;
use App\Models\Project;
use App\Models\SeoMeta;
use App\Models\Service;
use App\Services\Seo\SeoAuditor;
use App\Services\Seo\SeoResolver;
use App\Support\Permissions as P;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * 10.8 SEO overview (SEO group): every public URL with its score, issue count and last audit, plus
 * "Re-audit all" (queued) and the images-missing-alt count. Scores come from SeoAuditor (stored on
 * seo_meta); the page itself never re-renders the site.
 */
class SeoOverview extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPresentationChartLine;

    protected static string|UnitEnum|null $navigationGroup = 'SEO';

    protected static ?int $navigationSort = 1;

    protected static ?string $title = 'SEO overview';

    protected string $view = 'filament.pages.seo-overview';

    public static function canAccess(): bool
    {
        return Auth::user()?->can(P::page('SeoOverview')) ?? false;
    }

    public static function canAudit(): bool
    {
        return Auth::user()?->can(P::key('update', 'SeoMeta')) ?? false;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('reauditAll')
                ->label('Re-audit all')
                ->icon(Heroicon::OutlinedArrowPath)
                ->authorize(fn (): bool => self::canAudit())
                ->action(function (): void {
                    AuditSeo::dispatch();
                    Notification::make()->success()->title('SEO audit queued')->body('Refresh this page in a minute.')->send();
                }),
        ];
    }

    /** @return list<array{type: string, title: string, url: string, indexable: bool, score: ?int, issues: list<array<string, string>>, audited_at: ?string}> */
    public function rows(): array
    {
        $rows = [];
        foreach (SeoAuditor::candidates() as $model) {
            $meta = SeoResolver::for($model, 'en');
            $stored = SeoAuditor::stored($model);
            $rows[] = [
                'type' => self::typeLabel($model),
                'title' => $meta['title'],
                'url' => $meta['canonical'],
                'indexable' => (! ($seoMeta = $model->getAttribute('seoMeta')) instanceof SeoMeta || $seoMeta->robots_index) && ! ($model instanceof Project && $model->is_sample),
                'score' => $stored['score'] ?? null,
                'issues' => $stored['issues'] ?? [],
                'audited_at' => $stored['audited_at'] ?? null,
            ];
        }

        usort($rows, fn (array $a, array $b): int => ($a['score'] ?? -1) <=> ($b['score'] ?? -1));

        return $rows;
    }

    public function missingAltCount(): int
    {
        return MediaAsset::query()->missingAlt()->count();
    }

    private static function typeLabel(Model $model): string
    {
        return match (true) {
            $model instanceof PageModel => $model->slug === 'home' ? 'Home' : 'Page',
            $model instanceof Service => 'Service',
            $model instanceof Project => $model->is_sample ? 'Project (sample)' : 'Project',
            $model instanceof MaterialGuide => 'Guide',
            default => class_basename($model),
        };
    }
}
