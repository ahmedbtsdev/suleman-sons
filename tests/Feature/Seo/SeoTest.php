<?php

declare(strict_types=1);

use App\Enums\ContentStatus;
use App\Filament\Clusters\Settings\Pages\ManageSeoSettings;
use App\Filament\Resources\NotFoundLogs\Pages\ListNotFoundLogs;
use App\Filament\Resources\Redirects\Pages\ListRedirects;
use App\Filament\Resources\Redirects\RedirectExporter;
use App\Filament\Resources\Redirects\RedirectImporter;
use App\Jobs\RebuildSitemap;
use App\Jobs\RecordRedirectHit;
use App\Models\NotFoundLog;
use App\Models\Page;
use App\Models\Project;
use App\Models\Redirect;
use App\Models\SeoMeta;
use App\Models\Service;
use App\Services\Content\ContentVersion;
use App\Services\Seo\JsonLdBuilder;
use App\Services\Seo\NotFoundLogger;
use App\Services\Seo\SitemapBuilder;
use App\Settings\SeoSettings;
use Database\Seeders\SeoSeeder;
use Filament\Actions\Imports\Models\Import;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

// Tests 41, 43, 44, 45 (16.2) + M11 Phase-1 acceptance: head tags, GSC verification, the 13.4 indexing guard.

beforeEach(function (): void {
    seedSite();
    config(['ss.sitemap_path' => storage_path('framework/testing/sitemap-'.getmypid().'.xml')]);
    @unlink(SitemapBuilder::path());
});

afterEach(function (): void {
    @unlink(SitemapBuilder::path());
});

function allowIndexing(bool $on): void
{
    $seo = app(SeoSettings::class);
    $seo->allow_indexing = $on;
    $seo->save();
    ContentVersion::bump(); // the settings page does this on save; the home HTML is cached per version
}

/** @return array<string, mixed> the JSON-LD document of a rendered page */
function jsonLdOf(string $html): array
{
    preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
    expect($m[1])->toHaveCount(1);

    return json_decode($m[1][0], true, flags: JSON_THROW_ON_ERROR);
}

/** @param array<mixed> $node @return list<string> paths of null / '' / [] values */
function emptyProps(array $node, string $path = ''): array
{
    $found = [];
    foreach ($node as $key => $value) {
        if ($value === null || $value === '' || $value === []) {
            $found[] = $path.'/'.$key;
        } elseif (is_array($value)) {
            $found = [...$found, ...emptyProps($value, $path.'/'.$key)];
        }
    }

    return $found;
}

it('41: a slug change creates a 301 that the middleware serves; loops and chains are prevented', function (): void {
    $admin = staff('admin');
    $service = Service::query()->where('slug', 'red-structure')->firstOrFail();

    // Through the draft → publish flow (6.2).
    $service->saveDraft(['slug' => 'red-structure-works'], $admin);
    expect(Redirect::query()->count())->toBe(0); // a draft changes nothing live
    $service->publish($admin);

    $redirect = Redirect::query()->sole();
    expect($redirect->from_path)->toBe('/services/red-structure')
        ->and($redirect->to_url)->toBe('/services/red-structure-works')
        ->and($redirect->status_code)->toBe(301)
        ->and($redirect->source)->toBe('auto');

    Queue::fake();
    $this->get('/services/red-structure?utm_source=x')
        ->assertStatus(301)
        ->assertRedirect(url('/services/red-structure-works?utm_source=x'));
    Queue::assertPushed(RecordRedirectHit::class, fn (RecordRedirectHit $job): bool => $job->redirectId === $redirect->id);
    (new RecordRedirectHit($redirect->id))->handle();
    expect($redirect->fresh()->hits)->toBe(1);
    $this->get('/services/red-structure-works')->assertOk();

    // A second change re-points the first redirect (no chain).
    $service->refresh()->update(['slug' => 'red-structure-builds']);
    expect(Redirect::query()->where('from_path', '/services/red-structure')->value('to_url'))->toBe('/services/red-structure-builds')
        ->and(Redirect::query()->where('from_path', '/services/red-structure-works')->value('to_url'))->toBe('/services/red-structure-builds');

    // Changing back: the redirect from the new path is deleted (no loop) and the page answers again.
    $service->refresh()->update(['slug' => 'red-structure']);
    expect(Redirect::query()->where('from_path', '/services/red-structure')->exists())->toBeFalse()
        ->and(Redirect::query()->whereColumn('from_path', 'to_url')->exists())->toBeFalse();
    $this->get('/services/red-structure')->assertOk();
    $this->get('/services/red-structure-builds')->assertRedirect(url('/services/red-structure'));

    // Manual validation: self-loop and chain.
    expect(Redirect::problem('/a', '/a'))->toBe('A redirect cannot point to itself.')
        ->and(Redirect::problem('/x', '/services/red-structure-works'))->toContain('chain')
        ->and(Redirect::problem('/x', '/y'))->toBeNull();
});

it('41b: the redirect middleware normalizes paths and serves prefix, 302 and 410 rules', function (): void {
    Redirect::create(['from_path' => '/Old-Blog/', 'to_url' => '/projects', 'match_type' => 'prefix', 'status_code' => 302]);
    Redirect::create(['from_path' => '/gone', 'to_url' => '/', 'status_code' => 410]);
    Redirect::create(['from_path' => '/off', 'to_url' => '/', 'is_active' => false]);

    expect(Redirect::query()->where('to_url', '/projects')->value('from_path'))->toBe('/old-blog');
    $this->get('/old-blog/some/post')->assertStatus(302)->assertRedirect(url('/projects/some/post'));
    $this->get('/gone')->assertStatus(410);
    $this->get('/off')->assertNotFound();
    $this->post('/old-blog')->assertStatus(405); // GET/HEAD only
    $this->getJson('/api/v1/health')->assertOk(); // the API is never redirected
});

it('43: the sitemap lists home and published non-sample projects, never drafts, samples or noindex records', function (): void {
    $projects = Project::query()->orderBy('id')->get();
    expect($projects)->toHaveCount(6);
    [$real, $noindex, $sample] = [$projects[0], $projects[1], $projects[2]];
    $real->forceFill(['is_sample' => false])->save();
    $noindex->forceFill(['is_sample' => false])->save();
    $noindex->seoMeta()->save(new SeoMeta(['robots_index' => false]));

    $draft = $real->replicate(['pending_changes', 'pending_changes_at']);
    $draft->slug = 'draft-project';
    $draft->forceFill(['status' => ContentStatus::Draft, 'is_sample' => false, 'published_at' => null])->save();

    // A service is listed only once its seo_meta opts in (sitemap_include default off for services, 10.3).
    $service = Service::query()->where('slug', 'planning-estimation')->first() ?? Service::query()->firstOrFail();
    $service->seoMeta()->save(new SeoMeta(['sitemap_include' => true, 'sitemap_priority' => 0.7]));

    $xml = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')->getContent();
    expect(is_file(SitemapBuilder::path()))->toBeTrue();

    $doc = simplexml_load_string($xml);
    $doc->registerXPathNamespace('s', 'http://www.sitemaps.org/schemas/sitemap/0.9');
    $locs = array_map('strval', $doc->xpath('//s:url/s:loc'));
    $base = rtrim((string) config('ss.public_site_url'), '/');

    expect($locs)->toContain($base.'/')
        ->toContain($base.'/projects/'.$real->slug)
        ->toContain($base.'/services/'.$service->slug)
        ->not->toContain($base.'/projects/'.$noindex->slug)
        ->not->toContain($base.'/projects/'.$sample->slug)
        ->not->toContain($base.'/projects/draft-project')
        ->not->toContain($base.'/privacy') // legal pages are drafts until the client sends the text
        ->not->toContain($base.'/terms')
        ->and(collect($locs)->filter(fn (string $l): bool => str_contains($l, '/services/'))->count())->toBe(1);

    $home = $doc->xpath('//s:url[s:loc="'.$base.'/"]')[0];
    expect((string) $home->priority)->toBe('1.0')->and((string) $home->lastmod)->not->toBe('');
    expect($xml)->toContain('image:loc'); // the real project's cover

    // RebuildSitemap writes the same file; the nightly schedule is registered.
    (new RebuildSitemap)->handle(app(SitemapBuilder::class));
    expect(file_get_contents(SitemapBuilder::path()))->toContain($base.'/projects/'.$real->slug);
});

it('43b: publishing content queues a debounced sitemap rebuild', function (): void {
    Queue::fake();
    Service::query()->firstOrFail()->publish(staff('admin'));

    Queue::assertPushed(RebuildSitemap::class, fn ($job): bool => $job->delay !== null);
});

it('44: robots.txt disallows everything while allow_indexing is false, else serves the editor text', function (): void {
    expect(app(SeoSettings::class)->allow_indexing)->toBeFalse(); // seeded default (16.3 step 12)

    $this->get('/robots.txt')->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->assertContent("User-agent: *\nDisallow: /\n");
    $this->get('/')->assertSee('<meta name="robots" content="noindex">', false);
    $this->get('/projects')->assertSee('<meta name="robots" content="noindex">', false);

    allowIndexing(true);
    $body = $this->get('/robots.txt')->assertOk()->getContent();
    expect($body)->toContain("Disallow: /admin\n")
        ->toContain('Disallow: /api/')
        ->toContain('Sitemap: '.url('/sitemap.xml'))
        ->not->toContain('{sitemap_url}')
        ->not->toMatch('#^Disallow: /$#m');
    $this->get('/')->assertDontSee('<meta name="robots"', false);

    // Sample projects stay noindex even when indexing is allowed (10.2).
    $sample = Project::query()->firstOrFail();
    $this->get('/projects/'.$sample->slug)->assertOk()->assertHeader('X-Robots-Tag', 'noindex')
        ->assertSee('<meta name="robots" content="noindex">', false);
});

it('45: the home JSON-LD has a GeneralContractor without empty properties, an 8-question FAQPage and no reviews', function (): void {
    $doc = jsonLdOf($this->get('/')->assertOk()->getContent());
    expect($doc['@context'])->toBe('https://schema.org');
    $types = array_column($doc['@graph'], '@type');

    expect($types)->toContain('WebSite', 'GeneralContractor', 'WebPage', 'FAQPage', 'BreadcrumbList')
        ->and(array_count_values($types)['Service'])->toBe(Service::query()->published()->count())
        ->and(emptyProps($doc))->toBe([]);

    $org = collect($doc['@graph'])->firstWhere('@type', 'GeneralContractor');
    expect($org['@id'])->toEndWith('/#org')
        ->and($org['name'])->toBe('Suleman Sons Contractors & Builders')
        ->and($org['areaServed'])->toBe([['@type' => 'City', 'name' => 'Gujranwala']])
        // The office address (Master City, owner-provided 2026-11-26) is set; contact, geo and social are
        // not set yet: omitted, never invented. Hours are owner-provided 2026-12-08 (24/7, Monday to Sunday).
        ->and($org)->toHaveKey('address')
        ->and(json_encode($org['address']))->toContain('Master City')
        ->and($org)->toHaveKey('openingHoursSpecification')
        ->and($org)->not->toHaveKeys(['telephone', 'email', 'contactPoint', 'geo', 'sameAs']);

    $faq = collect($doc['@graph'])->firstWhere('@type', 'FAQPage');
    expect($faq['mainEntity'])->toHaveCount(8)
        ->and($faq['mainEntity'][0]['@type'])->toBe('Question')
        ->and($faq['mainEntity'][0]['acceptedAnswer']['text'])->not->toContain('<');

    $json = json_encode($doc);
    expect($json)->not->toContain('"Review"')->not->toContain('AggregateRating')->not->toContain('reviewRating');

    $service = collect($doc['@graph'])->firstWhere('@type', 'Service');
    expect($service['provider'])->toBe(['@id' => $org['@id']])->and($service)->toHaveKeys(['name', 'serviceType', 'description', 'areaServed']);
});

it('45b: JsonLdBuilder::clean drops null, empty strings and empty lists recursively', function (): void {
    expect(JsonLdBuilder::clean(['a' => null, 'b' => '', 'c' => [], 'd' => ['e' => null], 'f' => 0, 'g' => false, 'h' => ['x', '', 'y']]))
        ->toBe(['f' => 0, 'g' => false, 'h' => ['x', 'y']]);
});

it('renders the seeded home meta, Open Graph and canonical tags (10.1)', function (): void {
    $html = $this->get('/')->assertOk()->getContent();
    $base = rtrim((string) config('ss.public_site_url'), '/');

    expect($html)->toContain('<title>'.e(SeoSeeder::HOME_TITLE).'</title>')
        ->toContain('<meta name="description" content="'.e(SeoSeeder::HOME_DESCRIPTION).'">')
        ->toContain('<meta property="og:title" content="'.e(SeoSeeder::HOME_TITLE).'">')
        ->toContain('<meta property="og:image:alt" content="Suleman Sons Contractors &amp; Builders, Gujranwala">')
        ->toContain('<meta name="twitter:card" content="summary_large_image">')
        ->toContain('<link rel="canonical" href="'.$base.'/">')
        ->toMatch('#<meta property="og:image" content="[^"]*og-share[^"]*\.png">#');

    $meta = Page::home()->seoMeta;
    expect($meta->meta_title)->toBe('!'.SeoSeeder::HOME_TITLE)->and((float) $meta->sitemap_priority)->toBe(1.0);

    // Explicit meta wins; the title template applies unless the title starts with "!".
    $meta->update(['meta_title' => 'Plot to handover', 'canonical_url' => 'https://example.test/home']);
    $html = $this->get('/')->getContent();
    expect($html)->toContain('<title>'.e(str_replace('{title}', 'Plot to handover', app(SeoSettings::class)->title_template)).'</title>')
        ->toContain('<link rel="canonical" href="https://example.test/home">');
});

it('outputs the Search Console / Bing verification tags and serves the HTML-file method', function (): void {
    $this->get('/google1234abcd.html')->assertNotFound();

    $seo = app(SeoSettings::class);
    $seo->google_site_verification = 'google1234abcd.html';
    $seo->bing_site_verification = 'BING-TOKEN';
    $seo->save();
    ContentVersion::bump();

    $this->get('/')->assertSee('<meta name="google-site-verification" content="google1234abcd.html">', false)
        ->assertSee('<meta name="msvalidate.01" content="BING-TOKEN">', false);
    $this->get('/google1234abcd.html')->assertOk()->assertSee('google-site-verification: google1234abcd.html');
    $this->get('/googlewrong.html')->assertNotFound();
});

it('13.4: allow_indexing cannot be switched on while the launch checklist is red; a super admin overrides with confirmation', function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    expect(ManageSeoSettings::launchReady())->toBeFalse(); // fresh install: no enquiry inbox, SMTP test, backup …

    $this->actingAs(staff('admin'));
    Livewire::test(ManageSeoSettings::class)
        ->assertFormFieldDisabled('allow_indexing')
        ->assertActionHidden('overrideIndexing')
        ->fillForm(['allow_indexing' => true])
        ->call('save')
        ->assertHasNoFormErrors();
    expect(app(SeoSettings::class)->refresh()->allow_indexing)->toBeFalse();

    $this->actingAs(staff('super_admin'));
    Livewire::test(ManageSeoSettings::class)
        ->assertFormFieldDisabled('allow_indexing')
        ->assertActionVisible('overrideIndexing')
        ->callAction('overrideIndexing')
        ->assertHasNoActionErrors();
    expect(app(SeoSettings::class)->refresh()->allow_indexing)->toBeTrue()
        ->and(Activity::query()->where('log_name', 'settings')->where('description', 'like', 'Indexing allowed by super admin override%')->exists())->toBeTrue();

    // Once on, it can always be switched off again (by an admin too).
    $this->actingAs(staff('admin'));
    Livewire::test(ManageSeoSettings::class)
        ->assertFormFieldEnabled('allow_indexing')
        ->fillForm(['allow_indexing' => false])
        ->call('save')
        ->assertHasNoFormErrors();
    expect(app(SeoSettings::class)->refresh()->allow_indexing)->toBeFalse();
});

it('42: 404 logging increments hits and ignores the bot patterns', function (): void {
    // LogNotFound (10.4, M11-advanced, track H): one row per normalized path, hits++, last seen / referrer / UA.
    $this->get('/no-such-page', ['Referer' => 'https://example.test/somewhere', 'User-Agent' => 'TestBrowser/1.0'])->assertNotFound();
    $this->get('/No-Such-Page/?utm_source=x')->assertNotFound();
    $this->get('/projects/no-such-project')->assertNotFound();

    $log = NotFoundLog::query()->where('path', '/no-such-page')->sole();
    expect($log->hits)->toBe(2)
        ->and($log->path_hash)->toBe(hash('sha256', '/no-such-page'))
        ->and($log->last_seen_at)->not->toBeNull()
        ->and($log->first_seen_at)->not->toBeNull()
        ->and(NotFoundLog::query()->where('path', '/projects/no-such-project')->value('hits'))->toBe(1);

    // Bot noise, assets, the API, the admin and non-GET requests are never logged.
    foreach (['/wp-admin', '/wp-login.php', '/xmlrpc.php', '/.env', '/old/index.php', '/.git/config', '/phpmyadmin', '/site/js/missing.js', '/favicon-old.png'] as $path) {
        $this->get($path)->assertNotFound();
    }
    $this->getJson('/api/v1/nothing-here')->assertNotFound();
    $this->post('/no-such-form')->assertStatus(405);
    expect(NotFoundLog::query()->count())->toBe(2)
        ->and(NotFoundLogger::isBotNoise('/WP-Admin/setup-config.php'))->toBeTrue()
        ->and(NotFoundLogger::isBotNoise('/projects/old-house'))->toBeFalse();

    // A real page is not logged, and an ignored row keeps counting (it is only hidden from the list).
    $this->get('/')->assertOk();
    $log->update(['is_ignored' => true]);
    $this->get('/no-such-page')->assertNotFound();
    expect($log->fresh()->hits)->toBe(3)->and(NotFoundLog::query()->count())->toBe(2);
});

it('42b: the 404 log purges stale rows and "Create redirect" turns a 404 into a working 301', function (): void {
    $this->get('/old-services-page')->assertNotFound();
    $log = NotFoundLog::query()->sole();

    $stale = NotFoundLog::query()->forceCreate(['path' => '/stale', 'path_hash' => hash('sha256', '/stale'), 'hits' => 2, 'first_seen_at' => now()->subDays(200), 'last_seen_at' => now()->subDays(91)]);
    $busy = NotFoundLog::query()->forceCreate(['path' => '/busy', 'path_hash' => hash('sha256', '/busy'), 'hits' => 3, 'first_seen_at' => now()->subDays(200), 'last_seen_at' => now()->subDays(91)]);
    $this->artisan('seo:purge-not-found')->assertSuccessful();
    expect(NotFoundLog::query()->whereKey($stale->id)->exists())->toBeFalse()
        ->and(NotFoundLog::query()->whereKey($busy->id)->exists())->toBeTrue()
        ->and(NotFoundLog::query()->whereKey($log->id)->exists())->toBeTrue();

    $this->actingAs(staff('content_editor'));
    Livewire::test(ListNotFoundLogs::class)
        ->assertCanSeeTableRecords([$log, $busy])
        ->callAction(TestAction::make('createRedirect')->table($log), ['to_url' => '/old-services-page', 'status_code' => 301])
        ->assertHasActionErrors(['to_url']);
    Livewire::test(ListNotFoundLogs::class)
        ->callAction(TestAction::make('createRedirect')->table($log), ['to_url' => '/projects', 'status_code' => 301])
        ->assertHasNoActionErrors();

    $redirect = Redirect::query()->where('from_path', '/old-services-page')->sole();
    expect($log->fresh()->redirect_id)->toBe($redirect->id)->and($redirect->source)->toBe('manual');
    $this->get('/old-services-page')->assertRedirect(url('/projects'))->assertStatus(301);

    // Ignore + bulk ignore; viewers may read the log but not act on it.
    Livewire::test(ListNotFoundLogs::class)
        ->callAction(TestAction::make('ignore')->table($busy))
        ->assertHasNoActionErrors();
    expect($busy->fresh()->is_ignored)->toBeTrue();

    $this->actingAs(staff('viewer'));
    Livewire::test(ListNotFoundLogs::class)
        ->assertActionHidden(TestAction::make('createRedirect')->table($log->fresh()));
});

it('41c: redirects import from CSV (with the form validation) and export with the same columns', function (): void {
    $this->actingAs($user = staff('admin'));
    $import = new Import;
    $import->forceFill(['user_id' => $user->id, 'file_name' => 'r.csv', 'file_path' => 'r.csv', 'importer' => RedirectImporter::class, 'total_rows' => 3])->save();

    RedirectImporter::test(import: $import)->import(['from_path' => '/Old-Gallery/', 'to_url' => '/projects', 'status_code' => '302', 'match_type' => 'prefix', 'preserve_query' => 'no', 'is_active' => 'yes', 'notes' => 'from csv'])->assertImported();
    $redirect = Redirect::query()->where('from_path', '/old-gallery')->sole();
    expect($redirect->status_code)->toBe(302)->and($redirect->match_type)->toBe('prefix')->and($redirect->preserve_query)->toBeFalse()
        ->and($redirect->source)->toBe('import')->and($redirect->created_by)->toBe($user->id);

    // Same from_path again updates the row instead of duplicating it; empty cells keep the defaults.
    RedirectImporter::test(import: $import)->import(['from_path' => '/old-gallery', 'to_url' => '/', 'status_code' => '', 'match_type' => '', 'preserve_query' => '', 'is_active' => '', 'notes' => ''])->assertImported();
    expect(Redirect::query()->count())->toBe(1)->and($redirect->fresh()->to_url)->toBe('/')->and($redirect->fresh()->status_code)->toBe(301);

    // Self-loop and chain rows fail; an invalid status code is a validation error.
    RedirectImporter::test(import: $import)->import(['from_path' => '/loop', 'to_url' => '/loop'])->assertHasRowFailure('A redirect cannot point to itself.');
    RedirectImporter::test(import: $import)->import(['from_path' => '/chain', 'to_url' => '/old-gallery'])->assertHasRowFailure();
    expect(RedirectImporter::test(import: $import)->import(['from_path' => '/x', 'to_url' => '/', 'status_code' => '418'])->errors()->has('status_code'))->toBeTrue();

    expect(collect(RedirectExporter::getColumns())->map->getName()->take(7)->all())
        ->toBe(collect(RedirectImporter::getColumns())->map->getName()->all());

    Livewire::test(ListRedirects::class)->assertActionVisible('import')->assertActionVisible('export');
    $this->actingAs(staff('viewer'));
    Livewire::test(ListRedirects::class)->assertActionHidden('import')->assertActionVisible('export');
});
