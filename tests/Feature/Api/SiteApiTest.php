<?php

declare(strict_types=1);

use App\Models\Faq;
use App\Services\Content\ContentVersion;
use App\Settings\LeadSettings;
use App\Settings\MaintenanceSettings;
use Illuminate\Support\Facades\Route;

// M7: GET /api/v1/site and the content endpoints of 12.2, with caching (12.3), maintenance (9.5) and
// the api-read limiter (12.4). Test 36's API half: drafts never appear until publish.

beforeEach(function (): void {
    seedSite();
});

it('serves everything the home page needs, with the forms config', function (): void {
    $json = $this->getJson('/api/v1/site?locale=en')->assertOk()
        ->assertHeader('X-Content-Version', (string) ContentVersion::current())
        ->assertJsonPath('content_version', ContentVersion::current())
        ->assertJsonPath('locale', 'en')
        ->assertJsonPath('company.name', 'Suleman Sons Contractors & Builders')
        ->assertJsonPath('company.phones', [])
        ->assertJsonPath('sections.hero.anchor', 'hero')
        ->assertJsonPath('forms.enquiry_endpoint', url('/api/v1/enquiries'))
        ->assertJsonPath('forms.captcha', ['provider' => 'none', 'site_key' => null])
        ->assertJsonPath('forms.honeypot_field', 'company_website')
        ->assertJsonPath('forms.launch_blocked', true)
        ->assertJsonPath('estimator.prices_visible', false)
        ->assertJsonPath('reviews', [])
        ->assertJsonPath('reviews_mode', 'commitments')
        ->json();

    expect($json)->toHaveKeys(['branding', 'navigation', 'sections', 'services', 'stages', 'journey', 'process', 'projects', 'materials', 'faqs', 'commitments', 'service_areas', 'assistant', 'estimator', 'forms'])
        ->and($json['services'])->toHaveCount(7)
        ->and($json['faqs'])->toHaveCount(8)
        ->and($json['stages'])->toHaveCount(4)
        ->and(collect($json['projects'])->every(fn (array $p): bool => $p['is_sample'] === true))->toBeTrue()
        ->and($json['navigation']['header_cta']['href'])->toBe('#cost-estimator')
        ->and(json_encode($json))->not->toContain('PLACEHOLDER')->not->toContain('internal_total');
});

it('exposes the captcha provider and its public site key only', function (): void {
    $lead = app(LeadSettings::class);
    $lead->captcha_provider = 'turnstile';
    $lead->turnstile_site_key = '0x4AAA-site';
    $lead->save();
    ContentVersion::bump(); // ManageLeadSettings is a public settings page (captcha is in SS_CONFIG)

    $this->getJson('/api/v1/site')->assertOk()->assertJsonPath('forms.captcha', ['provider' => 'turnstile', 'site_key' => '0x4AAA-site']);
    $this->get('/')->assertSee('"captcha":{"provider":"turnstile","siteKey":"0x4AAA-site"}', false);
});

it('sends public caching headers with an ETag and answers 304 to If-None-Match (12.3)', function (): void {
    $response = $this->getJson('/api/v1/site')->assertOk();
    expect($response->headers->get('Cache-Control'))->toContain('public')->toContain('max-age=300')->toContain('stale-while-revalidate=86400');

    $etag = (string) $response->headers->get('ETag');
    expect($etag)->toStartWith('"v'.ContentVersion::current().'-');
    $this->getJson('/api/v1/site', ['If-None-Match' => $etag])->assertStatus(304);

    ContentVersion::bump();
    $this->getJson('/api/v1/site', ['If-None-Match' => $etag])->assertOk();
});

it('36 (API): drafts and pending changes stay out of /site until publish', function (): void {
    $faq = Faq::create(['number_label' => 'Q09', 'question' => ['en' => 'Draft question?'], 'answer' => ['en' => '<p>Draft</p>'], 'column' => 2, 'sort' => 99]);
    $this->getJson('/api/v1/site')->assertOk()->assertDontSee('Draft question?');
    $this->getJson('/api/v1/faqs')->assertOk()->assertJsonCount(8, 'data');

    $faq->publish(staff('admin'));
    $this->getJson('/api/v1/site')->assertOk()->assertSee('Draft question?')->assertJsonCount(9, 'faqs');
});

it('serves the content endpoints of 12.2 (published only, 404 otherwise)', function (): void {
    $this->getJson('/api/v1/services')->assertOk()->assertJsonCount(7, 'data')->assertJsonPath('data.0.number', '01');
    $this->getJson('/api/v1/services/red-structure')->assertOk()->assertJsonPath('data.name', 'Red Structure');
    $this->getJson('/api/v1/services/nope')->assertNotFound()->assertJson(['message' => 'Not found.']);
    $this->getJson('/api/v1/projects')->assertOk()->assertJsonCount(6, 'data')->assertJsonPath('meta.total', 6);
    $slug = $this->getJson('/api/v1/projects')->json('data.0.slug');
    $this->getJson('/api/v1/projects/'.$slug)->assertOk()->assertJsonStructure(['data' => ['slug', 'title', 'gallery', 'is_sample']]);
    $this->getJson('/api/v1/guides')->assertOk()->assertJsonCount(12, 'data');
    $this->getJson('/api/v1/faqs?group=general')->assertOk();
    $this->getJson('/api/v1/reviews')->assertOk()->assertExactJson(['data' => []]);
    $this->getJson('/api/v1/pages/privacy')->assertNotFound(); // a draft until the client sends the legal text
    $this->getJson('/api/v1/pages/home')->assertNotFound();
});

it('sits in the content group: maintenance 503, api-read limiter and HTTP caching on every content route', function (): void {
    foreach (['site', 'pages.show', 'services.index', 'services.show', 'projects.index', 'projects.show', 'guides.index', 'guides.show', 'faqs.index', 'reviews.index'] as $name) {
        $middleware = Route::getRoutes()->getByName('api.v1.'.$name)?->gatherMiddleware() ?? [];
        expect($middleware)->toContain('api.maintenance', 'throttle:api-read', 'api.cache:300', 'api.version');
    }

    $m = app(MaintenanceSettings::class);
    $m->enabled = true;
    $m->message = 'Back soon';
    $m->allowed_ips = [];
    $m->save();

    $this->getJson('/api/v1/site')->assertStatus(503)->assertExactJson(['maintenance' => true, 'message' => 'Back soon']);
});

it('keeps ss-api.js small: no framework, under 6.5 KB without comments and line breaks (13.3)', function (): void {
    $js = (string) file_get_contents(public_path('site/js/ss-api.js'));
    $stripped = str_replace("\n", '', (string) preg_replace('#/\*.*?\*/#s', '', $js));

    expect(strlen($stripped))->toBeLessThan(6656)
        ->and($js)->toContain('W.SSApi=')->not->toContain('import ')->not->toContain('require(');
});
