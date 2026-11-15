<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Cms\ContentOverlay;
use App\Http\Controllers\Site\HomeController;
use App\Http\Controllers\Site\PageController;
use App\Http\Controllers\Site\ProjectController;
use App\Http\Controllers\Site\ServiceController;
use App\Models\MaterialGuide;
use App\Models\MediaAsset;
use App\Models\Page;
use App\Models\Project;
use App\Models\SeoMeta;
use App\Models\Service;
use App\Settings\SeoSettings;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * 10.8 SEO checklist. audit($model) renders the record's public page (no HTTP request: the site
 * controllers are called directly) and returns a 0–100 score with a list of issues. Checks: meta title
 * present and 30–60 chars, description 70–160, exactly one H1, focus keyword in title / description /
 * first paragraph, image alt text (or decorative), OG image, canonical resolvable, indexable but not in
 * the sitemap, slug ≤ 75, internal links and anchors, JSON-LD required keys, duplicate titles.
 * Results are cached on the record's seo_meta row (seo_score, seo_issues, audited_at) without touching
 * the content version. Warnings never block saving (10.1).
 */
final class SeoAuditor
{
    public const WEIGHTS = ['error' => 15, 'warning' => 7, 'notice' => 2];

    /** Minimal required keys per JSON-LD @type (10.8). */
    public const REQUIRED_KEYS = [
        'WebSite' => ['name', 'url'],
        'GeneralContractor' => ['name', 'url'],
        'Organization' => ['name', 'url'],
        'LocalBusiness' => ['name', 'url'],
        'HomeAndConstructionBusiness' => ['name', 'url'],
        'WebPage' => ['url', 'name'],
        'FAQPage' => ['mainEntity'],
        'Question' => ['name', 'acceptedAnswer'],
        'Answer' => ['text'],
        'Service' => ['name', 'provider'],
        'BreadcrumbList' => ['itemListElement'],
        'ListItem' => ['position', 'name', 'item'],
        'CreativeWork' => ['name'],
        'Article' => ['headline'],
        'Review' => ['itemReviewed', 'author', 'reviewBody'],
        'AggregateRating' => ['ratingValue', 'reviewCount'],
        'Rating' => ['ratingValue'],
    ];

    /** @var array<string, list<string>>|null resolved title => candidate keys (for duplicate titles) */
    private ?array $titles = null;

    /**
     * Every record with a public page: published pages (home + legal/generic), services, projects (samples
     * too: they are listed as noindex) and guides when /guides/{slug} is routed.
     *
     * @return Collection<int, Model>
     */
    public static function candidates(): Collection
    {
        $items = collect();
        Page::query()->published()->with('seoMeta')->orderBy('sort')->get()->each(fn (Page $p) => $items->push($p));
        Service::query()->published()->with('seoMeta')->ordered()->get()->each(fn (Service $s) => $items->push($s));
        Project::query()->published()->with('seoMeta')->ordered()->get()->each(fn (Project $p) => $items->push($p));
        if (Route::has('site.guides.show')) {
            MaterialGuide::query()->published()->with('seoMeta')->ordered()->get()->each(fn (MaterialGuide $g) => $items->push($g));
        }

        return $items->values();
    }

    public static function key(Model $model): string
    {
        return $model->getMorphClass().':'.$model->getKey();
    }

    /** Audits every candidate and stores the results. Returns the number of audited records. */
    public function auditAll(): int
    {
        $this->titles = null;
        $count = 0;
        foreach (self::candidates() as $model) {
            $this->audit($model);
            $count++;
        }

        return $count;
    }

    /**
     * @return array{score: int, issues: list<array{code: string, severity: string, message: string}>, url: string}
     */
    public function audit(Model $model, bool $persist = true): array
    {
        $issues = [];
        $add = function (string $code, string $severity, string $message) use (&$issues): void {
            $issues[] = ['code' => $code, 'severity' => $severity, 'message' => $message];
        };

        $meta = method_exists($model, 'seoMetaFor') ? $model->seoMetaFor('en') : null;
        $resolved = SeoResolver::for($model, 'en');
        $url = $resolved['canonical'];
        $path = method_exists($model, 'publicPath') ? $model->publicPath() : null;

        // Title and description (10.1: warn, never block).
        $title = $resolved['title'];
        if (blank($meta?->meta_title)) {
            $add('meta_title_missing', 'warning', 'No meta title set: the page uses "'.$title.'".');
        }
        $length = mb_strlen($title);
        if ($length < 30 || $length > 60) {
            $add('title_length', 'warning', "The title has {$length} characters (recommended 30–60).");
        }
        $description = $resolved['description'];
        if (blank($meta?->meta_description)) {
            $add('meta_description_missing', 'notice', 'No meta description set: the page uses its summary or the site default.');
        }
        $length = mb_strlen($description);
        if ($length < 70 || $length > 160) {
            $add('description_length', 'warning', "The description has {$length} characters (recommended 70–160).");
        }

        // Duplicate titles across public pages.
        $others = array_values(array_diff($this->titleIndex()[mb_strtolower($title)] ?? [], [self::key($model)]));
        if ($others !== []) {
            $add('duplicate_title', 'warning', 'Another page has the same title ('.count($others).' more).');
        }

        // OG image, slug, canonical, sitemap.
        if ($resolved['og_image'] === null) {
            $add('og_image_missing', 'warning', 'No share (OG) image: set one in the SEO section or the SEO defaults.');
        }
        $slug = (string) $model->getAttribute('slug');
        if (mb_strlen($slug) > 75) {
            $add('slug_length', 'warning', 'The slug is longer than 75 characters.');
        }
        if (! self::canonicalResolves($url)) {
            $add('canonical_unresolvable', 'error', 'The canonical URL does not resolve to a page of this site: '.$url);
        }
        $sample = $model instanceof Project && $model->is_sample;
        $wantsIndex = ($meta === null || $meta->robots_index) && ! $sample;
        if ($sample) {
            $add('sample', 'notice', 'Sample project: always noindex and left out of the sitemap.');
        } elseif ($wantsIndex && ! self::inSitemap($model, $meta)) {
            $add('not_in_sitemap', 'warning', 'Indexable, but not in the sitemap ("Include in sitemap" is off).');
        }
        if (! app(SeoSettings::class)->allow_indexing) {
            $add('indexing_off', 'notice', 'Search engines are blocked site-wide until "Allow indexing" is switched on.');
        }

        // Media referenced by the record: alt text or decorative.
        foreach (['media_asset_id', 'cover_media_asset_id', 'inset_media_asset_id'] as $column) {
            $id = $model->getAttribute($column);
            if (is_numeric($id) && ($asset = MediaAsset::query()->find((int) $id)) !== null && $asset->isMissingAlt()) {
                $add('image_alt_missing', 'warning', 'Image "'.$asset->title.'" has no alt text and is not marked decorative.');
            }
        }

        // The rendered page.
        $html = self::render($model);
        if ($html === null) {
            $add('not_rendered', 'error', 'The public page could not be rendered.');
        } else {
            $this->auditHtml($html, $title, $description, (string) $meta?->focus_keyword, $add);
        }

        $score = max(0, 100 - array_sum(array_map(fn (array $i): int => self::WEIGHTS[$i['severity']] ?? 0, $issues)));
        $result = ['score' => $score, 'issues' => $issues, 'url' => $url];

        if ($persist) {
            self::store($model, $result, $meta);
        }

        return $result;
    }

    /** @param callable(string, string, string): void $add */
    private function auditHtml(string $html, string $title, string $description, string $keyword, callable $add): void
    {
        $dom = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $xpath = new DOMXPath($dom);

        $h1 = $xpath->query('//h1');
        $count = $h1 === false ? 0 : $h1->length;
        if ($count !== 1) {
            $add('h1_count', 'error', "The page has {$count} H1 headings (exactly one expected).");
        }

        // Images inside <main>: alt attribute present (alt="" = decorative is fine).
        $missing = 0;
        foreach ($xpath->query('//main//img') ?: [] as $img) {
            if ($img instanceof DOMElement && ! $img->hasAttribute('alt')) {
                $missing++;
            }
        }
        if ($missing > 0) {
            $add('img_alt_attribute', 'warning', "{$missing} image(s) on the page have no alt attribute.");
        }

        // Focus keyword (when set): title, description and first paragraph.
        if (trim($keyword) !== '') {
            $first = '';
            foreach ($xpath->query('//main//p') ?: [] as $p) {
                if (trim($p->textContent) !== '') {
                    $first = $p->textContent;
                    break;
                }
            }
            $where = array_keys(array_filter([
                'title' => ! str_contains(mb_strtolower($title), mb_strtolower($keyword)),
                'description' => ! str_contains(mb_strtolower($description), mb_strtolower($keyword)),
                'first paragraph' => ! str_contains(mb_strtolower($first), mb_strtolower($keyword)),
            ]));
            if ($where !== []) {
                $add('focus_keyword', 'warning', 'The focus keyword "'.$keyword.'" is missing from the '.implode(', ', $where).'.');
            }
        }

        // Internal links: in-page anchors exist; same-site paths resolve.
        $ids = [];
        foreach ($xpath->query('//*[@id]') ?: [] as $el) {
            if ($el instanceof DOMElement) {
                $ids[$el->getAttribute('id')] = true;
            }
        }
        $brokenAnchors = [];
        $brokenPaths = [];
        foreach ($xpath->query('//a[@href]') ?: [] as $a) {
            if (! $a instanceof DOMElement) {
                continue;
            }
            $href = trim($a->getAttribute('href'));
            if (str_starts_with($href, '#')) {
                if ($href !== '#' && ! isset($ids[substr($href, 1)])) {
                    $brokenAnchors[$href] = true;
                }

                continue;
            }
            $local = self::localPath($href);
            if ($local !== null && ! self::pathResolves($local)) {
                $brokenPaths[$local] = true;
            }
        }
        if ($brokenAnchors !== []) {
            $add('broken_anchor', 'warning', 'Links to missing sections: '.implode(', ', array_keys($brokenAnchors)).'.');
        }
        if ($brokenPaths !== []) {
            $add('broken_link', 'error', 'Internal links that return 404: '.implode(', ', array_keys($brokenPaths)).'.');
        }

        // JSON-LD: minimal required keys per type.
        $problems = [];
        foreach ($xpath->query('//script[@type="application/ld+json"]') ?: [] as $script) {
            $doc = json_decode((string) $script->textContent, true);
            if (! is_array($doc)) {
                $problems[] = 'invalid JSON';

                continue;
            }
            foreach ((array) ($doc['@graph'] ?? [$doc]) as $node) {
                if (is_array($node)) {
                    $problems = array_merge($problems, self::schemaProblems($node));
                }
            }
        }
        if ($problems !== []) {
            $add('jsonld_invalid', 'error', 'Structured data problems: '.implode('; ', array_unique($problems)).'.');
        }
    }

    /**
     * @param  array<string, mixed>  $node
     * @return list<string>
     */
    public static function schemaProblems(array $node): array
    {
        $problems = [];
        $type = $node['@type'] ?? null;
        if (is_string($type) && isset(self::REQUIRED_KEYS[$type])) {
            foreach (self::REQUIRED_KEYS[$type] as $key) {
                if (! array_key_exists($key, $node) || $node[$key] === null || $node[$key] === '' || $node[$key] === []) {
                    $problems[] = "{$type} without {$key}";
                }
            }
        }
        foreach ($node as $value) {
            if (is_array($value)) {
                foreach (array_is_list($value) ? $value : [$value] as $child) {
                    if (is_array($child)) {
                        $problems = array_merge($problems, self::schemaProblems($child));
                    }
                }
            }
        }

        return $problems;
    }

    /** @return array<string, list<string>> */
    private function titleIndex(): array
    {
        if ($this->titles !== null) {
            return $this->titles;
        }

        $this->titles = [];
        foreach (self::candidates() as $model) {
            if ($model instanceof Project && $model->is_sample) {
                continue; // noindex: duplicates do not compete in search
            }
            $this->titles[mb_strtolower(SeoResolver::for($model, 'en')['title'])][] = self::key($model);
        }

        return $this->titles;
    }

    /** Rendered public HTML of the record (null when it has no public page or fails to render). */
    public static function render(Model $model): ?string
    {
        try {
            $output = match (true) {
                $model instanceof Page && $model->slug === 'home' => HomeController::render(ContentOverlay::none()),
                $model instanceof Page => app(PageController::class)->show((string) $model->slug),
                $model instanceof Service => app(ServiceController::class)->show((string) $model->slug),
                $model instanceof Project => app(ProjectController::class)->show((string) $model->slug),
                default => null,
            };
        } catch (Throwable) {
            return null;
        }

        return match (true) {
            $output instanceof View => $output->render(),
            $output instanceof Response => (string) $output->getContent(),
            is_string($output) => $output,
            default => null,
        };
    }

    private static function canonicalResolves(string $url): bool
    {
        if (filter_var($url, FILTER_VALIDATE_URL) === false || ! in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true)) {
            return false;
        }

        $local = self::localPath($url);

        return $local === null || self::pathResolves($local);
    }

    /** The path of a same-site link (relative or with this site's host), else null (external, mailto:, tel:…). */
    private static function localPath(string $href): ?string
    {
        if ($href === '' || preg_match('#^(mailto:|tel:|javascript:|data:|https?://wa\.me)#i', $href) === 1) {
            return null;
        }

        $host = parse_url($href, PHP_URL_HOST);
        if (is_string($host)) {
            $own = array_filter([parse_url((string) config('app.url'), PHP_URL_HOST), parse_url((string) config('ss.public_site_url'), PHP_URL_HOST)]);
            if (! in_array($host, $own, true)) {
                return null;
            }
        } elseif (! str_starts_with($href, '/')) {
            return null;
        }

        return '/'.ltrim((string) parse_url($href, PHP_URL_PATH), '/');
    }

    /** Same-site path → a GET route matches and, for slug routes, a published record exists. */
    public static function pathResolves(string $path): bool
    {
        try {
            $route = Route::getRoutes()->match(Request::create($path, 'GET'));
        } catch (Throwable) {
            return false;
        }

        $slug = (string) $route->parameter('slug', '');

        return match ($route->getName()) {
            'site.services.show' => Service::query()->published()->where('slug', $slug)->exists(),
            'site.projects.show' => Project::query()->published()->where('slug', $slug)->exists(),
            'site.pages.show' => Page::query()->published()->where('slug', $slug)->exists(),
            default => true,
        };
    }

    private static function inSitemap(Model $model, ?SeoMeta $meta): bool
    {
        $default = ! ($model instanceof Service || $model instanceof MaterialGuide);
        if ($meta === null) {
            return $default;
        }

        return $meta->sitemap_include && blank($meta->canonical_url);
    }

    /**
     * Stores the result on the seo_meta row (query builder: no content-version bump, no sitemap rebuild).
     * A record without a row gets one with the defaults it already had (the sitemap default per type).
     *
     * @param  array{score: int, issues: list<array{code: string, severity: string, message: string}>, url: string}  $result
     */
    private static function store(Model $model, array $result, ?SeoMeta $meta): void
    {
        $values = ['seo_score' => $result['score'], 'seo_issues' => json_encode($result['issues'], JSON_UNESCAPED_UNICODE), 'audited_at' => now(), 'updated_at' => now()];

        if ($meta !== null) {
            DB::table('seo_meta')->where('id', $meta->getKey())->update($values);

            return;
        }

        DB::table('seo_meta')->insertOrIgnore($values + [
            'seoable_type' => $model->getMorphClass(),
            'seoable_id' => $model->getKey(),
            'locale' => 'en',
            'twitter_card' => 'summary_large_image',
            'robots_index' => true,
            'robots_follow' => true,
            'sitemap_include' => ! ($model instanceof Service || $model instanceof MaterialGuide),
            'sitemap_priority' => 0.5,
            'sitemap_changefreq' => 'monthly',
            'created_at' => now(),
        ]);
    }

    /**
     * The stored audit of a record (score, issues, audited_at), or null when it was never audited.
     *
     * @return array{score: int, issues: list<array<string, string>>, audited_at: ?string}|null
     */
    public static function stored(Model $model): ?array
    {
        $row = DB::table('seo_meta')->where('seoable_type', $model->getMorphClass())->where('seoable_id', $model->getKey())->where('locale', 'en')->first(['seo_score', 'seo_issues', 'audited_at']);
        if ($row === null || $row->audited_at === null) {
            return null;
        }

        $issues = json_decode((string) $row->seo_issues, true);

        return ['score' => (int) $row->seo_score, 'issues' => is_array($issues) ? array_values($issues) : [], 'audited_at' => (string) $row->audited_at];
    }
}
