<?php

declare(strict_types=1);

namespace App\Services\StaticExport;

use App\Cms\ContentOverlay;
use App\Http\Controllers\Site\HomeController;
use App\Http\Controllers\Site\PageController;
use App\Http\Controllers\Site\SeoFilesController;
use App\Models\Page;
use App\Services\Content\ContentVersion;
use App\Services\Seo\SitemapBuilder;
use App\Settings\SeoSettings;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use RuntimeException;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url as SitemapUrl;
use ZipArchive;

/**
 * 13.6 static export: renders `/` and the published legal/generic pages (and the blog, when it has
 * published posts) with published content only, into a self-contained folder that opens from disk:
 *
 * - `index.html`, `{slug}/index.html`, `sitemap.xml`, `robots.txt`, `site/` (copy of public/site) and
 *   `storage/` (only the media files the pages reference, originals + WebP conversions).
 * - Asset and media URLs inside tags become relative; links to exported pages point at `…/index.html`
 *   (works from disk and on any static host); links to pages that are not exported go to the live app.
 *   Canonical / og / JSON-LD URLs stay absolute on the base URL.
 * - SS_CONFIG.apiBase points at the Laravel API (CORS allow-list, 12.5), so forms and the estimator keep
 *   working, with the 13.5 fallbacks when the API is down. `ss-hydrate.js` refreshes changed copy.
 *
 * The folder is written next to the target and swapped in at the end, so a web server serving the warm
 * standby never sees a half-written copy. An existing target is only replaced when it carries our marker.
 */
final class StaticSiteExporter
{
    public const MARKER = '.ss-static-export';

    /** @var list<string> paths (no leading slash, '' = home) exported in this run */
    private array $paths = [];

    /** @var array<string, string> media path under the public disk => absolute source file */
    private array $media = [];

    /** @var list<string> */
    private array $missing = [];

    /**
     * @return array{path: string, base_url: string, api_base: string, hydrate: bool, content_version: int, pages: list<string>, files: int, media: int, missing_media: list<string>, warnings: list<string>, zip: string|null, exported_at: string}
     */
    public function export(?string $out = null, ?string $baseUrl = null, ?string $apiBase = null, ?bool $hydrate = null, bool $zip = false): array
    {
        $this->paths = [];
        $this->media = [];
        $this->missing = [];

        $out = self::resolveOut($out);
        $base = self::baseUrl($baseUrl);
        $api = self::apiBase($apiBase);
        $hydrate ??= (bool) config('ss.static_export.hydrate', true);
        $app = rtrim((string) config('app.url'), '/');

        $this->guardTarget($out);
        $tmp = $out.'.tmp-'.Str::lower(Str::random(8));
        File::ensureDirectoryExists($tmp);

        try {
            $pages = $this->renderPages($base, $api, $hydrate);
            $this->paths = array_keys($pages);

            foreach ($pages as $path => $html) {
                $depth = $path === '' ? 0 : substr_count($path, '/') + 1;
                $file = $tmp.'/'.($path === '' ? '' : $path.'/').'index.html';
                File::ensureDirectoryExists(dirname($file));
                File::put($file, $this->rewrite($html, $depth, $base, $app));
            }

            File::copyDirectory(public_path('site'), $tmp.'/site');
            foreach ($this->media as $rel => $source) {
                File::ensureDirectoryExists(dirname($tmp.'/storage/'.$rel));
                File::copy($source, $tmp.'/storage/'.$rel);
            }

            File::put($tmp.'/sitemap.xml', $this->sitemap($base));
            File::put($tmp.'/robots.txt', $this->robots($base));

            $report = [
                'path' => $out,
                'base_url' => $base,
                'api_base' => $api,
                'hydrate' => $hydrate,
                'content_version' => ContentVersion::current(),
                'pages' => array_map(fn (string $p): string => '/'.$p, $this->paths),
                'files' => 0,
                'media' => count($this->media),
                'missing_media' => array_values(array_unique($this->missing)),
                'warnings' => self::corsWarnings($base, $api),
                'zip' => null,
                'exported_at' => now()->toIso8601String(),
            ];
            File::put($tmp.'/'.self::MARKER, (string) json_encode(array_diff_key($report, ['files' => 1, 'zip' => 1, 'path' => 1]), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            $report['files'] = count(File::allFiles($tmp, true));

            if (is_dir($out)) {
                File::deleteDirectory($out);
            }
            if (! @rename($tmp, $out)) {
                File::copyDirectory($tmp, $out);
                File::deleteDirectory($tmp);
            }
        } catch (\Throwable $e) {
            File::deleteDirectory($tmp);

            throw $e;
        }

        if ($zip) {
            $report['zip'] = $this->zip($out);
        }

        return $report;
    }

    public static function resolveOut(?string $out): string
    {
        $out = (string) ($out ?: config('ss.static_export.path', storage_path('app/static-export')));
        if (! preg_match('#^([A-Za-z]:[\\\\/]|/|\\\\\\\\)#', $out)) {
            $out = base_path($out);
        }

        return rtrim(str_replace('\\', '/', $out), '/');
    }

    public static function baseUrl(?string $baseUrl = null): string
    {
        return rtrim((string) ($baseUrl ?: config('ss.static_export.base_url') ?: config('ss.public_site_url') ?: config('app.url')), '/');
    }

    public static function apiBase(?string $apiBase = null): string
    {
        return rtrim((string) ($apiBase ?: config('ss.static_export.api_base') ?: rtrim((string) config('app.url'), '/').'/api/v1'), '/');
    }

    /**
     * The last export's marker data (null when nothing was exported yet).
     *
     * @return array<string, mixed>|null
     */
    public static function lastExport(?string $out = null): ?array
    {
        $file = self::resolveOut($out).'/'.self::MARKER;
        if (! is_file($file)) {
            return null;
        }
        $data = json_decode((string) file_get_contents($file), true);

        return is_array($data) ? $data : null;
    }

    /**
     * 12.5: the static page calls the API cross-origin, so its origin must be on CORS_ALLOWED_ORIGINS.
     * Opening index.html from disk sends `Origin: null`.
     *
     * @return list<string>
     */
    public static function corsWarnings(string $base, string $api): array
    {
        $allowed = array_map(fn ($o): string => rtrim((string) $o, '/'), (array) config('cors.allowed_origins', []));
        if (in_array('*', $allowed, true)) {
            return [];
        }

        $warnings = [];
        $staticOrigin = self::origin($base);
        if ($staticOrigin !== self::origin($api) && ! in_array($staticOrigin, $allowed, true)) {
            $warnings[] = "The static host {$staticOrigin} is not in CORS_ALLOWED_ORIGINS: forms and the estimator will fall back to WhatsApp/email/localStorage there.";
        }
        if (! in_array('null', $allowed, true)) {
            $warnings[] = 'Opening index.html from disk sends "Origin: null". For a local test add null to CORS_ALLOWED_ORIGINS (never in production).';
        }

        return $warnings;
    }

    private static function origin(string $url): string
    {
        $parts = parse_url($url);
        if (! is_array($parts) || ! isset($parts['host'])) {
            return '';
        }

        return strtolower(($parts['scheme'] ?? 'https').'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : ''));
    }

    private function guardTarget(string $out): void
    {
        $forbidden = array_map(fn (string $p): string => rtrim(str_replace('\\', '/', $p), '/'), [
            base_path(), public_path(), storage_path(), storage_path('app'), storage_path('app/public'), resource_path(), app_path(),
            base_path('vendor'), database_path(), config_path(), dirname(base_path()),
        ]);
        if ($out === '' || in_array(strtolower($out), array_map('strtolower', $forbidden), true)) {
            throw new RuntimeException("Refusing to export into {$out}.");
        }
        if (is_file($out)) {
            throw new RuntimeException("{$out} is a file.");
        }
        if (is_dir($out) && ! is_file($out.'/'.self::MARKER) && (new \FilesystemIterator($out))->valid()) {
            throw new RuntimeException("{$out} is not empty and was not written by site:export; choose another --out.");
        }
    }

    /** @return array<string, string> path => html */
    private function renderPages(string $base, string $api, bool $hydrate): array
    {
        return self::onBaseUrl($base, fn (): array => ExportMode::run($api, $hydrate, function (): array {
            $pages = ['' => HomeController::render(ContentOverlay::none())];

            Page::query()->published()->where('slug', '!=', 'home')->where('template', '!=', 'home')->orderBy('sort')->pluck('slug')
                ->each(function (string $slug) use (&$pages): void {
                    $pages[$slug] = app(PageController::class)->show($slug)->render();
                });

            foreach (StaticExportPages::extra() as $path => $render) {
                $pages[trim($path, '/')] = $render();
            }

            return $pages;
        }));
    }

    /**
     * Runs $callback with url()/route()/asset() and canonical URLs on the static base URL, then restores the
     * generator exactly (production forces https; a queue worker keeps running after the export).
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    private static function onBaseUrl(string $base, callable $callback): mixed
    {
        $generator = URL::getFacadeRoot();
        /** @var array{0: string|null, 1: string|null} $previous */
        $previous = (fn (): array => [$this->forcedRoot, $this->forceScheme])->call($generator);

        $publicSiteUrl = config('ss.public_site_url');

        URL::forceRootUrl($base);
        URL::forceScheme((string) (parse_url($base, PHP_URL_SCHEME) ?: 'https'));
        config(['ss.public_site_url' => $base]); // canonical URLs (SeoResolver)

        try {
            return $callback();
        } finally {
            URL::forceRootUrl($previous[0]);
            URL::forceScheme($previous[1] !== null ? rtrim($previous[1], ':/') : null);
            config(['ss.public_site_url' => $publicSiteUrl]);
        }
    }

    /** Relative asset/media URLs and exported-page links inside tags (canonical, alternate and meta tags keep absolute URLs). */
    private function rewrite(string $html, int $depth, string $base, string $app): string
    {
        $rel = str_repeat('../', $depth);
        $roots = array_values(array_unique([$base, $app]));
        $quoted = implode('|', array_map(fn (string $r): string => preg_quote($r, '#'), $roots));
        $mediaRoots = array_values(array_unique([$base.'/storage', $app.'/storage', rtrim($this->mediaDisk()->url(''), '/')]));
        $mediaQuoted = implode('|', array_map(fn (string $r): string => preg_quote($r, '#'), $mediaRoots));

        $html = (string) preg_replace_callback('#<(?!/)([a-zA-Z][a-zA-Z0-9-]*)\b[^>]*>#s', function (array $m) use ($rel, $quoted, $mediaQuoted, $app): string {
            $tag = $m[0];
            $name = strtolower($m[1]);
            if ($name === 'meta' || ($name === 'link' && preg_match('#\brel="(canonical|alternate)"#', $tag))) {
                return $tag;
            }

            // Media (public disk) and site assets.
            $tag = (string) preg_replace_callback('#(?:'.$mediaQuoted.')/([^"\'\s,)?]+)#', function (array $s): string {
                return $this->collectMedia(rawurldecode($s[1])) ? "\0REL\0storage/".$s[1] : $s[0];
            }, $tag);
            $tag = str_replace("\0REL\0", $rel, $tag);
            $tag = (string) preg_replace('#(?:'.$quoted.')/site/#', $rel.'site/', $tag);

            if ($name === 'a') {
                $tag = (string) preg_replace_callback('#\bhref="((?:'.$quoted.')(?:/[^"]*)?|/(?!/)[^"]*)"#', fn (array $h): string => 'href="'.e($this->pageLink(html_entity_decode($h[1]), $rel, $quoted, $app), false).'"', $tag);
            }

            return $tag;
        }, $html);

        // What is left (og/twitter image meta, JSON-LD) must stay absolute: the copied file on the static base URL.
        return (string) preg_replace_callback('#(?:'.$mediaQuoted.')/([^"\'\s,)?<\\\\]+)#', function (array $s) use ($base): string {
            return $this->collectMedia(rawurldecode($s[1])) ? $base.'/storage/'.$s[1] : $s[0];
        }, $html);
    }

    private function pageLink(string $href, string $rel, string $quoted, string $app): string
    {
        $path = (string) preg_replace('#^(?:'.$quoted.')#', '', $href);
        $fragment = '';
        if (($p = strpos($path, '#')) !== false) {
            $fragment = substr($path, $p);
            $path = substr($path, 0, $p);
        }
        $query = '';
        if (($q = strpos($path, '?')) !== false) {
            $query = substr($path, $q);
            $path = substr($path, 0, $q);
        }
        $path = trim($path, '/');

        if ($query === '' && in_array($path, $this->paths, true)) {
            return $rel.($path === '' ? '' : $path.'/').'index.html'.$fragment;
        }

        return $app.'/'.$path.$query.$fragment;
    }

    private function collectMedia(string $path): bool
    {
        if (isset($this->media[$path])) {
            return true;
        }
        if (str_contains($path, '..') || str_contains($path, "\0")) {
            $this->missing[] = $path;

            return false;
        }
        $source = $this->mediaDisk()->path($path);
        if (! is_file($source)) {
            $this->missing[] = $path;

            return false;
        }
        $this->media[$path] = $source;

        return true;
    }

    private function mediaDisk(): FilesystemAdapter
    {
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk((string) config('media-library.disk_name', 'public'));

        return $disk;
    }

    /** sitemap.xml of the exported URLs only (the static host serves nothing else). */
    private function sitemap(string $base): string
    {
        $built = self::onBaseUrl($base, fn (): Sitemap => app(SitemapBuilder::class)->build());

        $wanted = array_map(fn (string $p): string => rtrim($base.'/'.$p, '/'), $this->paths);
        $sitemap = Sitemap::create();
        foreach ($built->getTags() as $tag) {
            if ($tag instanceof SitemapUrl && in_array(rtrim($tag->url, '/'), $wanted, true)) {
                $sitemap->add($tag);
            }
        }

        return $sitemap->render();
    }

    private function robots(string $base): string
    {
        return self::onBaseUrl($base, fn (): string => (string) app(SeoFilesController::class)->robots(app(SeoSettings::class))->getContent());
    }

    private function zip(string $out): string
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('The PHP zip extension is not available.');
        }
        $target = (string) config('ss.static_export.zip_path', storage_path('app/static-export.zip'));
        File::ensureDirectoryExists(dirname($target));
        $tmp = $target.'.tmp';
        @unlink($tmp);

        $zip = new ZipArchive;
        if ($zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException("Cannot write {$tmp}.");
        }
        foreach (File::allFiles($out, true) as $file) {
            $zip->addFile($file->getPathname(), str_replace('\\', '/', $file->getRelativePathname()));
        }
        $zip->close();

        @unlink($target);
        rename($tmp, $target);

        return $target;
    }
}
