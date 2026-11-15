<?php

declare(strict_types=1);

use App\Estimator\Contracts\EstimatorConfig;
use App\Estimator\EstimateInput;
use App\Estimator\EstimatorEngine;
use App\Estimator\EstimatorSettingsConfig;
use App\Events\Estimator\EstimatorConfigChanged;
use App\Models\Estimate;
use App\Models\Lead;
use App\Services\Content\ContentVersion;
use App\Services\Spam\IpHasher;
use App\Settings\EstimatorSettings;
use App\Settings\MaintenanceSettings;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Unit\Estimator\Support\DbFixture;

// Tests 14–17 (16.2, estimator API) plus config, health, maintenance and caching (12.2–12.4, 9.5).

beforeEach(function (): void {
    RateLimiter::clear('calc:'.IpHasher::hash('127.0.0.1'));
    DbFixture::seedConfig();
    $this->version = DbFixture::version(['status' => 'active', 'effective_from' => now()->subDay()->toDateString(), 'is_verified' => false]);
});

function showPrices(bool $on): void
{
    $settings = app(EstimatorSettings::class);
    $settings->show_prices = $on;
    $settings->save();
}

it('14: hides money when prices are hidden, but stores the internal totals', function (): void {
    $response = $this->postJson('/api/v1/estimator/calculate', DbFixture::inputArray())->assertOk();

    expect($response->json())->not->toHaveKey('money')
        ->and($response->json('prices_visible'))->toBeFalse()
        ->and($response->json('priced'))->toBeTrue()
        ->and($response->json('areas.total_covered_sqft'))->toEqual(2150)
        ->and($response->json('request_quote_message'))->toBe(app(EstimatorConfig::class)->requestQuoteMessage())
        ->and($response->json('reference'))->toMatch('/^SS-E-\d{4}-\d{6}$/');

    $estimate = Estimate::query()->where('token', $response->json('estimate_token'))->firstOrFail();
    expect($estimate->internal_total_min_pkr)->toBe(5750000)
        ->and($estimate->internal_total_max_pkr)->toBe(6900000)
        ->and($estimate->prices_visible)->toBeFalse()
        ->and($estimate->source->value)->toBe('public');

    $response->assertHeader('Cache-Control', 'no-store, private');
    $response->assertHeader('X-Content-Version');
});

it('15: keeps prices hidden for an unverified version even with show_prices on; shows the engine money when verified', function (): void {
    showPrices(true);

    $hidden = $this->postJson('/api/v1/estimator/calculate', DbFixture::inputArray())->assertOk();
    expect($hidden->json())->not->toHaveKey('money')->and($hidden->json('prices_visible'))->toBeFalse();

    $this->version->forceFill(['is_verified' => true])->save();

    $visible = $this->postJson('/api/v1/estimator/calculate', DbFixture::inputArray())->assertOk();
    $expected = app(EstimatorEngine::class)->calculate(EstimateInput::fromArray(DbFixture::inputArray()))
        ->toPublicArray(app(EstimatorConfig::class), true);

    expect($visible->json('prices_visible'))->toBeTrue()
        ->and($visible->json('money'))->toEqual(json_decode((string) json_encode($expected['money']), true))
        ->and($visible->json('money.total.min'))->toBe(5750000)
        ->and($visible->json('money.total.max'))->toBe(6900000);
});

it('16: reuses the estimate token and rate-limits the 31st call in a minute', function (): void {
    $first = $this->postJson('/api/v1/estimator/calculate', DbFixture::inputArray())->assertOk();
    $token = $first->json('estimate_token');

    $second = $this->postJson('/api/v1/estimator/calculate', array_merge(DbFixture::inputArray(), [
        'estimate_token' => $token,
        'floors' => 3,
    ]))->assertOk();

    expect($second->json('estimate_token'))->toBe($token)
        ->and($second->json('reference'))->toBe($first->json('reference'))
        ->and(Estimate::query()->count())->toBe(1)
        ->and(Estimate::query()->first()->floors)->toBe(3);

    for ($i = 3; $i <= 30; $i++) {
        $this->postJson('/api/v1/estimator/calculate', array_merge(DbFixture::inputArray(), ['estimate_token' => $token]))->assertOk();
    }

    $this->postJson('/api/v1/estimator/calculate', DbFixture::inputArray())
        ->assertStatus(429)
        ->assertJson(['message' => 'Too many requests'])
        ->assertJsonStructure(['retry_after']);
});

it('16b: never continues an estimate already linked to a lead', function (): void {
    $first = $this->postJson('/api/v1/estimator/calculate', DbFixture::inputArray())->assertOk();
    $lead = Lead::factory()->create();
    Estimate::query()->where('token', $first->json('estimate_token'))->update(['lead_id' => $lead->id]);

    $second = $this->postJson('/api/v1/estimator/calculate', array_merge(DbFixture::inputArray(), ['estimate_token' => $first->json('estimate_token')]))->assertOk();

    expect($second->json('estimate_token'))->not->toBe($first->json('estimate_token'))
        ->and(Estimate::query()->count())->toBe(2);
});

it('17: validates floors, the own marla standard and accepts dimensions without a standard', function (): void {
    foreach ([0, 5] as $floors) {
        $this->postJson('/api/v1/estimator/calculate', array_merge(DbFixture::inputArray(), ['floors' => $floors]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['floors']);
    }

    $this->postJson('/api/v1/estimator/calculate', array_merge(DbFixture::inputArray(), [
        'plot' => ['mode' => 'dimensions', 'length_ft' => 30, 'width_ft' => 60],
        'marla_standard' => null,
    ]))->assertOk()->assertJsonPath('areas.plot_area_sqft', 1800);

    $response = $this->postJson('/api/v1/estimator/calculate', array_merge(DbFixture::inputArray(), [
        'marla_standard' => ['mode' => 'own', 'sqft_per_marla' => 50],
    ]))->assertStatus(422)->assertJsonValidationErrors(['marla_standard.sqft_per_marla']);

    expect($response->json('message'))->toBeString()->not->toBe('');
});

it('answers 422 as JSON even without an Accept header (FormData posts)', function (): void {
    $this->post('/api/v1/estimator/calculate', ['floors' => 9])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['package', 'floors']);
});

it('serves the public estimator config without any rate figure, with ETag and 304', function (): void {
    $response = $this->getJson('/api/v1/estimator/config')->assertOk()
        ->assertJsonPath('prices_visible', false)
        ->assertJsonPath('rate_version.code', 'RV-TEST')
        ->assertJsonPath('rate_version.verified', false)
        ->assertJsonPath('max_floors', 4)
        ->assertJsonPath('roof_types', ['Flat slab', 'Other']);

    expect(collect($response->json('packages'))->pluck('key'))->toContain('grey_structure', 'renovation')
        ->and(collect($response->json('building_toggles'))->firstWhere('key', 'mumty'))->toMatchArray(['has_area' => true])
        ->and((string) $response->getContent())->not->toContain('rate_min')->not->toContain('1800');

    $etag = $response->headers->get('ETag');
    expect($etag)->toStartWith('"v'.ContentVersion::current().'-')
        ->and($response->headers->get('Cache-Control'))->toContain('max-age=300')->toContain('stale-while-revalidate=86400');

    $this->getJson('/api/v1/estimator/config', ['If-None-Match' => $etag])->assertStatus(304);
});

it('bumps the content version when the estimator config changes (12.3)', function (): void {
    $before = ContentVersion::current();
    EstimatorConfigChanged::dispatch('test');

    expect(ContentVersion::current())->toBe($before + 1);
    $this->getJson('/api/v1/estimator/config')->assertHeader('X-Content-Version', (string) ($before + 1));
});

it('reads EstimatorSettings through the bound adapter', function (): void {
    $settings = app(EstimatorSettings::class);
    $settings->max_floors = 3;
    $settings->reference_marla_sqft = 272.25;
    $settings->save();

    $config = app(EstimatorConfig::class);
    expect($config)->toBeInstanceOf(EstimatorSettingsConfig::class)
        ->and($config->maxFloors())->toBe(3)
        ->and($config->referenceMarlaSqft())->toBe('272.25');

    $this->postJson('/api/v1/estimator/calculate', array_merge(DbFixture::inputArray(), ['floors' => 4]))
        ->assertStatus(422)->assertJsonValidationErrors(['floors']);
});

it('reports health without secrets', function (): void {
    $this->getJson('/api/v1/health')->assertOk()
        ->assertJson(['status' => 'ok', 'db' => true, 'version' => '1.0.0'])
        ->assertJsonStructure(['queue_backlog']);
});

it('9.5: answers 503 on content endpoints in maintenance mode, while enquiries keep working', function (): void {
    $m = app(MaintenanceSettings::class);
    $m->enabled = true;
    $m->message = 'Back soon';
    $m->allowed_ips = [];
    $m->save();

    $this->getJson('/api/v1/estimator/config')->assertStatus(503)->assertExactJson(['maintenance' => true, 'message' => 'Back soon'])
        ->assertHeader('Retry-After');
    $this->postJson('/api/v1/estimator/calculate', DbFixture::inputArray())->assertStatus(503);

    Notification::fake();
    $this->post('/api/v1/enquiries', [
        'name' => 'Ali', 'phone' => '03001234567', 'location' => 'Gujranwala', 'projectType' => 'New House',
        'plotSize' => '5 Marla', 'form_elapsed_ms' => 9000,
    ])->assertStatus(201);
    $this->postJson('/api/v1/callbacks', ['name' => 'Ali', 'phone' => '03001234568', 'form_elapsed_ms' => 9000])->assertStatus(201);
});
