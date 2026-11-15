<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Models\MaterialGuide;
use App\Models\Page;
use App\Models\Post;
use App\Models\Project;
use App\Models\SeoMeta;
use App\Models\Service;
use App\Settings\SeoSettings;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;

/**
 * 10.5: sitemap.xml from published, indexable records (no crawling): home (1.0), non-sample projects,
 * services/guides only when their seo_meta has sitemap_include on (default off until the client
 * approves dedicated pages, Q13), published legal pages (0.3) and SeoSettings.sitemap_extra_urls.
 * Drafts, sample projects and noindex / sitemap_include=false records are left out.
 */
final class SitemapBuilder
{
    public static function path(): string
    {
        return (string) config('ss.sitemap_path', public_path('sitemap.xml'));
    }

    public function build(): Sitemap
    {
        $sitemap = Sitemap::create();

        $home = Page::query()->published()->with('seoMeta')->where('slug', 'home')->first();
        if ($home !== null && $this->allowed($home->seoMeta, true)) {
            $sitemap->add($this->url('/', $home, $home->seoMeta, 1.0, 'weekly'));
        }

        Page::query()->published()->with('seoMeta')->where('slug', '!=', 'home')->where('template', '!=', 'home')->get()
            ->filter(fn (Page $p): bool => $this->allowed($p->seoMeta, true))
            ->each(fn (Page $p) => $sitemap->add($this->url((string) $p->publicPath(), $p, $p->seoMeta, 0.3, 'yearly')));

        Project::query()->published()->with(['seoMeta', 'cover.media'])->where('is_sample', false)->ordered()->get()
            ->filter(fn (Project $p): bool => $this->allowed($p->seoMeta, true))
            ->each(function (Project $p) use ($sitemap): void {
                $url = $this->url((string) $p->publicPath(), $p, $p->seoMeta, 0.6, 'monthly');
                if ($p->cover !== null) {
                    $url->addImage(url($p->cover->url()), (string) $p->cover->altText());
                }
                $sitemap->add($url);
            });

        Service::query()->published()->with('seoMeta')->ordered()->get()
            ->filter(fn (Service $s): bool => $this->allowed($s->seoMeta, false))
            ->each(fn (Service $s) => $sitemap->add($this->url((string) $s->publicPath(), $s, $s->seoMeta, 0.7, 'monthly')));

        if (Route::has('site.guides.show')) {
            MaterialGuide::query()->published()->with('seoMeta')->ordered()->get()
                ->filter(fn (MaterialGuide $g): bool => $this->allowed($g->seoMeta, false))
                ->each(fn (MaterialGuide $g) => $sitemap->add($this->url((string) $g->publicPath(), $g, $g->seoMeta, 0.5, 'monthly')));
        }

        // Track J (optional blog): /blog (only while a post is published) and each published, indexable post.
        if (Route::has('site.blog.show')) {
            $posts = Post::query()->published()->with(['seoMeta', 'cover.media'])->latestFirst()->get()
                ->filter(fn (Post $p): bool => $this->allowed($p->seoMeta, true));
            if ($posts->isNotEmpty()) {
                $sitemap->add(Url::create(SeoResolver::absolute('/blog'))->setPriority(0.5)->setChangeFrequency('weekly')
                    ->setLastModificationDate($posts->first()->published_at ?? now()));
            }
            $posts->each(function (Post $p) use ($sitemap): void {
                $url = $this->url((string) $p->publicPath(), $p, $p->seoMeta, 0.5, 'monthly');
                if ($p->cover !== null && $p->cover->url() !== '') {
                    $url->addImage(url($p->cover->url()), (string) $p->cover->altText());
                }
                $sitemap->add($url);
            });
        }

        foreach (app(SeoSettings::class)->sitemap_extra_urls as $extra) {
            if (is_string($extra) && $extra !== '') {
                $sitemap->add(Url::create(str_starts_with($extra, 'http') ? $extra : SeoResolver::absolute($extra)));
            }
        }

        return $sitemap;
    }

    /** Builds and writes the file; returns the number of URLs. */
    public function write(): int
    {
        $sitemap = $this->build();
        $path = self::path();
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }
        $sitemap->writeToFile($path);

        return count($sitemap->getTags());
    }

    /** No row = the default (true for pages/projects, false for services/guides). */
    private function allowed(?SeoMeta $meta, bool $default): bool
    {
        if ($meta === null) {
            return $default;
        }

        return $meta->robots_index && $meta->sitemap_include && blank($meta->canonical_url);
    }

    private function url(string $path, Model $model, ?SeoMeta $meta, float $priority, string $changefreq): Url
    {
        $lastmod = $model->getAttribute('published_at') ?? $model->getAttribute('updated_at');

        $url = Url::create(SeoResolver::absolute($path))
            ->setPriority($meta !== null ? (float) $meta->sitemap_priority : $priority)
            ->setChangeFrequency($meta?->sitemap_changefreq ?: $changefreq);

        if ($lastmod instanceof CarbonInterface) {
            $url->setLastModificationDate($lastmod);
        }

        // 10.5 / 10.7 (track H): xhtml:link alternates, only when hreflang is enabled and translated content exists.
        foreach (Hreflang::alternates($model, $path) as $alternate) {
            $url->addAlternate($alternate['href'], $alternate['hreflang']);
        }

        return $url;
    }
}
