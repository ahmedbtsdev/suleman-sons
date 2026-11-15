<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Jobs\ExportStaticSiteJob;
use App\Models\User;
use App\Services\StaticExport\StaticSiteExporter;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * SEO → Static export (13.6, Phase 2): "Export static site" (queued) and the ZIP download.
 * Gated by the custom permission export_static_site (super_admin, admin; 5.2).
 */
class StaticExport extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static string|UnitEnum|null $navigationGroup = 'SEO';

    protected static ?int $navigationSort = 90;

    protected static ?string $title = 'Static export';

    protected static ?string $slug = 'static-export';

    protected string $view = 'filament.pages.static-export';

    public static function canAccess(): bool
    {
        return Auth::user()?->can('export_static_site') ?? false;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportStaticSite')
                ->label('Export static site')
                ->icon(Heroicon::OutlinedArrowDownOnSquareStack)
                ->requiresConfirmation()
                ->modalDescription('Renders the home page, the published legal pages and the blog with published content only, copies the assets and builds a ZIP. It runs on the queue; this page shows the result when it is done.')
                ->authorize(fn (): bool => self::canAccess())
                ->action(function (): void {
                    $user = Auth::user();
                    ExportStaticSiteJob::dispatch($user instanceof User ? (int) $user->getKey() : null);
                    activity('system')->causedBy($user)->log('Static site export requested');
                    Notification::make()->success()->title('Static export queued')->body('Refresh this page in a minute.')->send();
                }),
        ];
    }

    /** @return array<string, mixed> */
    public function info(): array
    {
        $zip = (string) config('ss.static_export.zip_path');
        $base = StaticSiteExporter::baseUrl();
        $api = StaticSiteExporter::apiBase();

        return [
            'last' => StaticSiteExporter::lastExport(),
            'path' => StaticSiteExporter::resolveOut(null),
            'base_url' => $base,
            'api_base' => $api,
            'hydrate' => (bool) config('ss.static_export.hydrate', true),
            'nightly' => (bool) config('ss.static_export.nightly', false),
            'warnings' => StaticSiteExporter::corsWarnings($base, $api),
            'zip' => is_file($zip) ? [
                'size' => number_format((int) filesize($zip) / 1048576, 2).' MB',
                'date' => date('d M Y H:i', (int) filemtime($zip)),
                'url' => route('ops.static-export.download'),
            ] : null,
        ];
    }
}
