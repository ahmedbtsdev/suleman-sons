<?php

declare(strict_types=1);

use App\Filament\Pages\StaticExport;
use App\Jobs\ExportStaticSiteJob;
use App\Models\Page;
use App\Services\Content\ContentVersion;
use App\Services\StaticExport\ExportMode;
use App\Services\StaticExport\StaticSiteExporter;
use Filament\Notifications\DatabaseNotification;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

/*
 * Track J (Phase 2): BACKEND-PLAN 13.6 / M14 static export, checklist item 36.
 */

beforeEach(function (): void {
    seedSite();
    $this->out = storage_path('framework/testing/static-export-'.uniqid());
    $this->zip = storage_path('framework/testing/static-export-'.uniqid().'.zip');
    config([
        'app.url' => 'http://cms.test',
        'ss.static_export.path' => $this->out,
        'ss.static_export.zip_path' => $this->zip,
        'ss.static_export.base_url' => 'https://static.example.pk',
        'ss.static_export.api_base' => 'http://cms.test/api/v1',
        'ss.static_export.hydrate' => true,
        'cors.allowed_origins' => ['null', 'https://static.example.pk'],
    ]);
    // The seeded legal pages are drafts; publish privacy so it is exported (terms stays a draft).
    Page::query()->where('slug', 'privacy')->firstOrFail()->publish();
});

afterEach(function (): void {
    File::deleteDirectory($this->out);
    @unlink($this->zip);
});

it('writes a working static copy with relative assets, media and the API base (item 36)', function (): void {
    $rootBefore = url('/');
    $this->artisan('site:export')->expectsOutputToContain('Static site written to')->assertSuccessful();
    expect(url('/'))->toBe($rootBefore)->and(config('ss.public_site_url'))->not->toBe('https://static.example.pk'); // generator restored

    foreach (['index.html', 'privacy/index.html', 'sitemap.xml', 'robots.txt', 'site/css/site.css', 'site/js/runtime.js', 'site/js/ss-api.js', 'site/js/site.js', 'site/js/ss-hydrate.js', StaticSiteExporter::MARKER] as $file) {
        expect(is_file($this->out.'/'.$file))->toBeTrue($file);
    }
    expect(is_dir($this->out.'/terms'))->toBeFalse();

    $html = (string) file_get_contents($this->out.'/index.html');

    // Assets and media are relative (index.html opens from disk); nothing points at the app's /site or /storage.
    expect($html)->toContain('<link rel="stylesheet" href="site/css/site.css?v=')
        ->toContain('<script src="site/js/site.js?v=')
        ->toContain('<script src="site/js/ss-hydrate.js?v=')
        ->not->toContain('http://cms.test/site/')
        ->not->toContain('https://static.example.pk/site/')
        ->and(preg_match('#src="storage/\d+/[^"]+\.(jpg|png)"#', $html))->toBe(1)
        ->and(preg_match('#<(img|link|source)[^>]+"https?://[^"]+/storage/#', $html))->toBe(0);

    // Every referenced media file was copied.
    preg_match_all('#(?:src|href)="(storage/[^"?]+)"#', $html, $m);
    expect($m[1])->not->toBeEmpty();
    foreach (array_unique($m[1]) as $rel) {
        expect(is_file($this->out.'/'.rawurldecode($rel)))->toBeTrue($rel);
    }

    // SS_CONFIG points at the API (cross-origin, CORS allow-list) with the hydrate flag.
    preg_match('#window\.SS_CONFIG = (\{.*?\});</script>#s', $html, $cfg);
    $config = json_decode($cfg[1], true);
    expect($config['apiBase'])->toBe('http://cms.test/api/v1')
        ->and($config['enquiryEndpoint'])->toBe('http://cms.test/api/v1/enquiries')
        ->and($config['static'])->toBeTrue()
        ->and($config['hydrate'])->toBeTrue()
        ->and($config['contentVersion'])->toBe(ContentVersion::current());

    // Canonical / og stay absolute on the static base URL.
    expect(preg_match('#<link rel="canonical" href="https://static\.example\.pk/?">#', $html))->toBe(1);

    // data-cms-key attributes for ss-hydrate.js (13.6): headings, ledes, FAQ answers, service copy.
    expect($html)->toContain('data-cms-key="sections.faqs.heading"')
        ->toContain('data-cms-key="sections.hero.subheadline"')
        ->toContain('data-cms-key="faqs.0.question"')
        ->toContain('data-cms-key="faqs.0.answer_html" data-cms-html')
        ->toContain('data-cms-key="services.0.description"');

    // Privacy page: one level deeper, links back to the exported home page.
    $privacy = (string) file_get_contents($this->out.'/privacy/index.html');
    expect($privacy)->toContain('href="../site/css/site.css?v=')
        ->toContain('href="../index.html')
        ->not->toContain('href="http://cms.test/"');

    // sitemap.xml / robots.txt on the static base URL, exported pages only.
    $sitemap = (string) file_get_contents($this->out.'/sitemap.xml');
    expect($sitemap)->toContain('https://static.example.pk')->not->toContain('http://cms.test');
    expect((string) file_get_contents($this->out.'/robots.txt'))->toContain('Disallow: /'); // allow_indexing=false before launch

    expect(Activity::query()->where('description', 'Static site exported')->exists())->toBeTrue();
});

it('leaves the normal site output unchanged outside an export', function (): void {
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->not->toContain('data-cms-key="sections.')
        ->not->toContain('data-cms-key="faqs.')
        ->not->toContain('ss-hydrate.js')
        ->not->toContain('"hydrate"')
        ->and(ExportMode::active())->toBeFalse()
        ->and(ExportMode::attr('x'))->toBe('')
        ->and(ExportMode::adjustConfig(['apiBase' => 'a']))->toBe(['apiBase' => 'a']);
});

it('honours --no-hydrate, --base-url and --api-base, and replaces only its own folder', function (): void {
    $this->artisan('site:export', ['--no-hydrate' => true, '--base-url' => 'https://www.example.pk', '--api-base' => 'https://cms.example.pk/api/v1'])->assertSuccessful();

    $html = (string) file_get_contents($this->out.'/index.html');
    expect($html)->not->toContain('ss-hydrate.js')
        ->not->toContain('data-cms-key="sections.')
        ->toContain('"apiBase":"https:\/\/cms.example.pk\/api\/v1"')
        ->toContain('https://www.example.pk');

    // A second export replaces the folder (marker present).
    file_put_contents($this->out.'/stale.html', 'old');
    $this->artisan('site:export')->assertSuccessful();
    expect(is_file($this->out.'/stale.html'))->toBeFalse()->and(is_file($this->out.'/index.html'))->toBeTrue();

    // A non-empty folder that site:export did not write is never deleted.
    $foreign = storage_path('framework/testing/foreign-'.uniqid());
    File::ensureDirectoryExists($foreign);
    file_put_contents($foreign.'/keep.txt', 'mine');
    $this->artisan('site:export', ['--out' => $foreign])->expectsOutputToContain('was not written by site:export')->assertFailed();
    expect(is_file($foreign.'/keep.txt'))->toBeTrue();
    File::deleteDirectory($foreign);

    $this->artisan('site:export', ['--out' => base_path()])->expectsOutputToContain('Refusing to export')->assertFailed();
});

it('lets the exported page reach the local API cross-origin (12.5 CORS, opened from disk = Origin null)', function (): void {
    $this->withHeaders(['Origin' => 'null', 'Access-Control-Request-Method' => 'POST', 'Access-Control-Request-Headers' => 'content-type'])
        ->options('/api/v1/enquiries')
        ->assertNoContent()
        ->assertHeader('Access-Control-Allow-Origin', 'null');

    $this->withHeaders(['Origin' => 'https://static.example.pk'])->getJson('/api/v1/site')
        ->assertOk()->assertHeader('Access-Control-Allow-Origin', 'https://static.example.pk');

    $this->withHeaders(['Origin' => 'https://evil.example'])->getJson('/api/v1/site')
        ->assertOk()->assertHeaderMissing('Access-Control-Allow-Origin');

    expect(StaticSiteExporter::corsWarnings('https://static.example.pk', 'http://cms.test/api/v1'))->toBe([]);
    config(['cors.allowed_origins' => []]);
    expect(StaticSiteExporter::corsWarnings('https://static.example.pk', 'http://cms.test/api/v1'))->toHaveCount(2);
});

it('offers the admin "Export static site" action and ZIP download only with export_static_site (5.2)', function (): void {
    foreach (['super_admin' => 200, 'admin' => 200, 'content_editor' => 403, 'sales' => 403, 'viewer' => 403] as $role => $status) {
        $this->actingAs(staff($role))->get('/admin/static-export')->assertStatus($status);
        $this->actingAs(staff($role))->get('/admin/static-export/download')->assertStatus($status === 200 ? 404 : 403);
    }

    Queue::fake();
    $admin = staff('admin');
    $this->actingAs($admin);
    Livewire::test(StaticExport::class)->callAction('exportStaticSite');
    Queue::assertPushed(ExportStaticSiteJob::class, fn (ExportStaticSiteJob $job): bool => $job->requestedBy === $admin->id);

    // The job writes the folder and the ZIP, then notifies the requester (database notification).
    Notification::fake();
    (new ExportStaticSiteJob($admin->id))->handle(app(StaticSiteExporter::class));
    expect(is_file($this->zip))->toBeTrue();
    Notification::assertSentTo($admin, DatabaseNotification::class);

    $zip = new ZipArchive;
    $zip->open($this->zip);
    expect($zip->locateName('index.html'))->not->toBeFalse()
        ->and($zip->locateName('site/js/ss-hydrate.js'))->not->toBeFalse();
    $zip->close();

    $this->get('/admin/static-export')->assertOk()->assertSee('Download ZIP')->assertSee('/privacy');
    $this->get('/admin/static-export/download')->assertOk()->assertHeader('Content-Type', 'application/zip');
    expect(Activity::query()->where('description', 'Static export downloaded')->exists())->toBeTrue();
});

it('schedules the nightly warm-standby export only when enabled (15.5)', function (): void {
    $event = collect(app(Schedule::class)->events())->first(fn ($e): bool => str_contains((string) $e->command, 'site:export'));

    expect($event)->not->toBeNull()->and($event->expression)->toBe('45 3 * * *');
    config(['ss.static_export.nightly' => false]);
    expect($event->filtersPass($this->app))->toBeFalse();
    config(['ss.static_export.nightly' => true]);
    expect($event->filtersPass($this->app))->toBeTrue();
});

it('ships a small dependency-free ss-hydrate.js with a silent fallback', function (): void {
    $js = (string) file_get_contents(public_path('site/js/ss-hydrate.js'));

    expect($js)->toContain('data-cms-key')
        ->toContain("'/site?locale='")
        ->toContain('AbortController')
        ->toContain("['catch']")
        ->toContain('content_version')
        ->and(strlen((string) preg_replace('#/\*.*?\*/|\s+#s', '', $js)))->toBeLessThan(2600);
});
