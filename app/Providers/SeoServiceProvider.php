<?php

declare(strict_types=1);

namespace App\Providers;

use App\Jobs\RebuildSitemap;
use App\Models\MaterialGuide;
use App\Models\Page;
use App\Models\Project;
use App\Models\SeoMeta;
use App\Models\Service;
use App\Settings\SeoSettings;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\ServiceProvider;
use Throwable;

/**
 * Track D (M11): SEO wiring. Any save of a public, sitemap-relevant record queues a debounced
 * sitemap rebuild (unique job, 60 s delay, 10.5).
 */
class SeoServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        foreach ([Page::class, Service::class, Project::class, MaterialGuide::class, SeoMeta::class] as $model) {
            $model::saved(fn () => RebuildSitemap::debounced());
            $model::deleted(fn () => RebuildSitemap::debounced());
        }

        // 10.6: persistent admin warning while search engines are blocked.
        FilamentView::registerRenderHook(PanelsRenderHook::CONTENT_START, function (): string {
            try {
                if (app(SeoSettings::class)->allow_indexing) {
                    return '';
                }
            } catch (Throwable) {
                return '';
            }

            return '<div role="status" style="margin-bottom:1rem;padding:.6rem .9rem;border-radius:.5rem;background:#fef3c7;color:#78350f;font-size:.875rem">'
                .'Search engines are blocked: "Allow indexing" is off in Settings → SEO defaults (robots.txt disallows everything, every page is noindex).</div>';
        });
    }
}
