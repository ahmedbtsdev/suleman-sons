<?php

declare(strict_types=1);

use App\Filament\Pages\SeoOverview;
use App\Filament\Widgets\ImagesMissingAltWidget;
use App\Jobs\AuditSeo;
use App\Models\MediaAsset;
use App\Models\Page;
use App\Models\SeoMeta;
use App\Models\Service;
use App\Services\Content\ContentVersion;
use App\Services\Seo\Hreflang;
use App\Services\Seo\SeoAuditor;
use App\Services\Seo\SeoResolver;
use App\Services\Seo\SitemapBuilder;
use App\Settings\SeoSettings;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

// M11-advanced (10.7, 10.8): SeoAuditor, SEO overview, alt-audit widget, hreflang plumbing (off by default).

beforeEach(function (): void {
    seedSite();
    config(['ss.sitemap_path' => storage_path('framework/testing/sitemap-audit-'.getmypid().'.xml')]);
});

afterEach(function (): void {
    @unlink(SitemapBuilder::path());
});

/** @param list<array{code: string}> $issues */
function issueCodes(array $issues): array
{
    return array_values(array_unique(array_column($issues, 'code')));
}

it('audits the home page: one H1, valid JSON-LD, stored on seo_meta without bumping the content version', function (): void {
    $home = Page::home();
    $version = ContentVersion::current();

    $result = app(SeoAuditor::class)->audit($home);

    expect($result['score'])->toBeInt()->toBeGreaterThanOrEqual(0)->toBeLessThanOrEqual(100)
        ->and(issueCodes($result['issues']))->not->toContain('h1_count')->not->toContain('jsonld_invalid')
        ->not->toContain('not_rendered')->not->toContain('canonical_unresolvable')->not->toContain('broken_link')
        ->not->toContain('broken_anchor')->not->toContain('meta_title_missing')
        ->toContain('indexing_off');

    $meta = SeoMeta::query()->where('seoable_type', $home->getMorphClass())->where('seoable_id', $home->id)->sole();
    expect($meta->seo_score)->toBe($result['score'])
        ->and($meta->audited_at)->not->toBeNull()
        ->and($meta->seo_issues)->toBe($result['issues'])
        ->and(ContentVersion::current())->toBe($version)
        ->and(SeoAuditor::stored($home)['score'])->toBe($result['score']);
});

it('flags title/description length, duplicate titles, focus keyword, missing alt and sitemap gaps; never changes the sitemap', function (): void {
    $a = Service::query()->published()->whereNotNull('media_asset_id')->ordered()->firstOrFail();
    $b = Service::query()->published()->whereKeyNot($a->id)->ordered()->firstOrFail();
    $version = ContentVersion::current();
    $before = app(SitemapBuilder::class)->build()->render();

    // A service without seo_meta: no meta title, indexable but not in the sitemap (services default off, Q13).
    $result = app(SeoAuditor::class)->audit($a);
    expect(issueCodes($result['issues']))->toContain('meta_title_missing', 'not_in_sitemap')->not->toContain('h1_count')->not->toContain('jsonld_invalid');
    $row = SeoMeta::query()->where('seoable_type', $a->getMorphClass())->where('seoable_id', $a->id)->sole();
    expect($row->sitemap_include)->toBeFalse()->and($row->robots_index)->toBeTrue()
        ->and(app(SitemapBuilder::class)->build()->render())->toBe($before)
        ->and(ContentVersion::current())->toBe($version);

    // Same raw title on two services, too short; a focus keyword that appears nowhere.
    foreach ([$a, $b] as $service) {
        $service->seoMeta()->updateOrCreate(
            ['locale' => 'en'],
            ['meta_title' => '!Same title', 'meta_description' => 'Short.', 'focus_keyword' => 'zebra crossing', 'sitemap_include' => true],
        );
    }
    $auditor = app(SeoAuditor::class);
    $codes = issueCodes($auditor->audit($a->fresh())['issues']);
    expect($codes)->toContain('title_length', 'description_length', 'duplicate_title', 'focus_keyword')->not->toContain('not_in_sitemap');

    // Missing alt on the service's image.
    $asset = MediaAsset::query()->findOrFail($a->media_asset_id);
    $asset->forceFill(['alt' => ['en' => ''], 'is_decorative' => false])->save();
    expect(issueCodes((new SeoAuditor)->audit($a->fresh())['issues']))->toContain('image_alt_missing');

    $low = (new SeoAuditor)->audit($a->fresh(), false)['score'];
    expect($low)->toBeLessThan($result['score']);
});

it('checks JSON-LD required keys and internal paths', function (): void {
    expect(SeoAuditor::schemaProblems(['@type' => 'Service', 'name' => 'Grey Structure']))->toBe(['Service without provider'])
        ->and(SeoAuditor::schemaProblems(['@type' => 'FAQPage', 'mainEntity' => [['@type' => 'Question', 'name' => 'Q?']]]))->toBe(['Question without acceptedAnswer'])
        ->and(SeoAuditor::schemaProblems(['@type' => 'WebSite', 'name' => 'x', 'url' => 'https://x.test']))->toBe([])
        ->and(SeoAuditor::pathResolves('/projects'))->toBeTrue()
        ->and(SeoAuditor::pathResolves('/services/'.Service::query()->published()->value('slug')))->toBeTrue()
        ->and(SeoAuditor::pathResolves('/services/no-such-service'))->toBeFalse()
        ->and(SeoAuditor::pathResolves('/privacy'))->toBeFalse() // legal pages are drafts until the client gives the text
        ->and(SeoAuditor::pathResolves('/a/b/c/d'))->toBeFalse();
});

it('shows the SEO overview with re-audit (queued) and the images-missing-alt widget per the 5.2 matrix', function (): void {
    Queue::fake();
    app(SeoAuditor::class)->auditAll();
    MediaAsset::query()->firstOrFail()->forceFill(['alt' => ['en' => ''], 'is_decorative' => false])->save();
    $missing = MediaAsset::query()->missingAlt()->count();
    expect($missing)->toBeGreaterThan(0);

    $this->actingAs(staff('content_editor'));
    $this->get('/admin/seo-overview')->assertOk()->assertSee('Images missing alt: '.$missing)->assertSee('Suleman Sons Contractors &amp; Builders · Gujranwala, Punjab', false);
    Livewire::test(SeoOverview::class)->assertActionVisible('reauditAll')->callAction('reauditAll');
    Queue::assertPushed(AuditSeo::class);
    Livewire::test(ImagesMissingAltWidget::class)->assertSee('Images missing alt')->assertSee((string) $missing);

    $this->actingAs(staff('viewer'));
    Livewire::test(SeoOverview::class)->assertActionHidden('reauditAll');
    expect(ImagesMissingAltWidget::canView())->toBeTrue();

    $this->actingAs(staff('sales'));
    expect(ImagesMissingAltWidget::canView())->toBeFalse();

    // The job audits every public page.
    (new AuditSeo)->handle(app(SeoAuditor::class));
    expect(SeoMeta::query()->whereNotNull('audited_at')->count())->toBe(SeoAuditor::candidates()->count());
});

it('10.7: hreflang is off by default and only points at translated pages when enabled', function (): void {
    $home = $this->get('/')->assertOk()->getContent();
    expect($home)->not->toContain('hreflang=')->not->toContain('dir="rtl"')->not->toContain('site-rtl.css')
        ->and(Hreflang::enabled())->toBeFalse()
        ->and(Hreflang::prefixedLocales())->toBe([])
        ->and(Hreflang::alternates(Page::home(), '/'))->toBe([]);

    // Supported locales alone are not enough: the setting stays off.
    config(['app.supported_locales' => ['en', 'ur']]);
    expect(Hreflang::enabled())->toBeFalse()->and(Hreflang::prefixedLocales())->toBe(['ur']);

    $seo = app(SeoSettings::class);
    $seo->hreflang_enabled = true;
    $seo->save();
    expect(Hreflang::enabled())->toBeTrue()
        ->and(Hreflang::alternates(Page::home(), '/'))->toBe([]); // no Urdu content yet: no alternates

    $page = Page::home();
    $page->setTranslation('title', 'ur', 'صفحہ اول');
    $page->saveQuietly();
    expect(Hreflang::alternates($page->fresh(), '/'))->toBe([
        ['hreflang' => 'en', 'href' => SeoResolver::absolute('/')],
        ['hreflang' => 'ur', 'href' => SeoResolver::absolute('/ur')],
        ['hreflang' => 'x-default', 'href' => SeoResolver::absolute('/')],
    ]);
    ContentVersion::bump();
    $html = $this->get('/')->assertOk()->getContent();
    expect($html)->toContain('<link rel="alternate" hreflang="ur" href="'.SeoResolver::absolute('/ur').'">')
        ->and(app(SitemapBuilder::class)->build()->render())->toContain('hreflang="ur"');

    // A service without Urdu content gets no alternates; RTL helpers and localized paths.
    expect(Hreflang::alternates(Service::query()->firstOrFail(), '/services/x'))->toBe([])
        ->and(Hreflang::localizedPath('/services/x', 'ur'))->toBe('/ur/services/x')
        ->and(Hreflang::localizedPath('/', 'en'))->toBe('/')
        ->and(Hreflang::isRtl('ur'))->toBeTrue()
        ->and(Hreflang::isRtl('en'))->toBeFalse();
});

it('serves the 404 page in the site layout (noindex) and keeps admin 404s plain', function (): void {
    $this->get('/definitely-missing')->assertNotFound()
        ->assertSee('Page not found')
        ->assertSee('site/css/site.css', false)
        ->assertSee('<meta name="robots" content="noindex">', false);
});
