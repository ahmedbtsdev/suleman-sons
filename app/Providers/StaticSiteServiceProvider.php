<?php

declare(strict_types=1);

namespace App\Providers;

use App\Http\Controllers\Site\PostController;
use App\Jobs\RebuildSitemap;
use App\Models\Post;
use App\Services\StaticExport\StaticExportPages;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

/**
 * Track J (Phase 2): static export (13.6), ss-hydrate.js keys, lead retention (8.9), optional blog (M12).
 *
 * `@cms('sections.faqs.heading')` / `@cmsHtml('faqs.0.answer_html')` print a `data-cms-key` attribute only
 * while `site:export` renders (ExportMode). Normal page output is byte-for-byte unchanged.
 */
class StaticSiteServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Blade::directive('cms', fn (string $expression): string => "<?php echo \\App\\Services\\StaticExport\\ExportMode::attr({$expression}); ?>");
        Blade::directive('cmsHtml', fn (string $expression): string => "<?php echo \\App\\Services\\StaticExport\\ExportMode::attr({$expression}, true); ?>");

        // Blog: a saved/deleted post queues the debounced sitemap rebuild (10.5), like pages and projects.
        Post::saved(fn () => RebuildSitemap::debounced());
        Post::deleted(fn () => RebuildSitemap::debounced());

        // Static export: /blog and every published post, only while the blog has published posts.
        StaticExportPages::register('blog', function (): array {
            $slugs = Post::query()->published()->latestFirst()->pluck('slug');
            if ($slugs->isEmpty()) {
                return [];
            }

            $pages = ['blog' => fn (): string => view('site.blog.index', PostController::indexData())->render()];
            foreach ($slugs as $slug) {
                $pages['blog/'.$slug] = fn (): string => view('site.blog.show', PostController::showData(
                    Post::query()->published()->with(['category', 'cover.media', 'seoMeta'])->where('slug', $slug)->firstOrFail()
                ))->render();
            }

            return $pages;
        });
    }
}
