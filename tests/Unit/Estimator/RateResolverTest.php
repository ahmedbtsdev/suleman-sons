<?php

declare(strict_types=1);

use App\Estimator\EstimateInput;
use App\Estimator\EstimatorEngine;
use App\Estimator\RateResolver;
use App\Models\ConstructionStage;
use App\Models\Material;
use App\Models\MaterialPrice;
use App\Models\StageMaterialWeight;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Unit\Estimator\Support\DbFixture;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Carbon::setTestNow(Carbon::parse('2026-11-20 10:00:00', 'Asia/Karachi'));
    DbFixture::seedConfig();
});

afterEach(fn () => Carbon::setTestNow());

// BACKEND-PLAN 16.2 test 11.
it('resolves the active version by date, respecting boundaries and ignoring drafts and archived versions', function (): void {
    $old = DbFixture::version(['code' => 'RV-OLD', 'status' => 'active', 'effective_from' => '2026-01-01', 'effective_to' => '2026-11-30'], false);
    $new = DbFixture::version(['code' => 'RV-NEW', 'status' => 'active', 'effective_from' => '2026-12-01'], false);
    DbFixture::version(['code' => 'RV-DRAFT', 'status' => 'draft', 'effective_from' => '2026-11-25'], false);
    DbFixture::version(['code' => 'RV-ARCH', 'status' => 'archived', 'effective_from' => '2026-11-28'], false);

    $resolver = new RateResolver;
    $at = fn (string $d) => $resolver->for(CarbonImmutable::parse($d, 'Asia/Karachi'))?->code;

    expect($at('2025-12-31'))->toBeNull()
        ->and($at('2026-01-01'))->toBe('RV-OLD')
        ->and($at('2026-11-29'))->toBe('RV-OLD')
        ->and($at('2026-11-30'))->toBe('RV-OLD')
        ->and($at('2026-12-01'))->toBe('RV-NEW')
        ->and($at('2027-06-01'))->toBe('RV-NEW')
        ->and($resolver->for()?->code)->toBe('RV-OLD'); // today = 2026-11-20
});

it('reproduces golden example A through the database path, and a draft only when selected explicitly', function (): void {
    $version = DbFixture::version(['status' => 'active', 'effective_from' => '2026-11-01']);
    $input = EstimateInput::fromArray(DbFixture::inputArray());
    $engine = app(EstimatorEngine::class);

    $result = $engine->calculate($input);
    expect($result->rateVersionCode)->toBe('RV-TEST')
        ->and($result->totalMin)->toBe(5_750_000)
        ->and($result->totalMax)->toBe(6_900_000)
        ->and($result->perSqftMin)->toBe(2670)
        ->and($result->perSqftMax)->toBe(3210);

    $draft = DbFixture::version(['code' => 'RV-DRAFT', 'status' => 'draft', 'contingency_pct' => '10.00']);
    expect($engine->calculate($input)->rateVersionCode)->toBe('RV-TEST')
        ->and($engine->calculate($input, null, $draft)->rateVersionCode)->toBe('RV-DRAFT');
});

it('reproduces golden example B through the database path (material prices by date)', function (): void {
    $steel = Material::query()->where('key', 'steel')->firstOrFail();
    $version = DbFixture::version([
        'status' => 'active', 'effective_from' => '2026-11-01',
        'material_indexing_enabled' => true, 'material_baseline' => [(string) $steel->id => '250000'],
    ]);
    StageMaterialWeight::query()->create([
        'rate_version_id' => $version->id,
        'construction_stage_id' => ConstructionStage::query()->where('key', 'red_structure')->value('id'),
        'material_id' => $steel->id,
        'weight' => '0.25',
    ]);
    MaterialPrice::query()->create(['material_id' => $steel->id, 'price' => '250000', 'effective_on' => '2026-11-01']);
    MaterialPrice::query()->create(['material_id' => $steel->id, 'price' => '275000', 'effective_on' => '2026-11-15']);
    MaterialPrice::query()->create(['material_id' => $steel->id, 'price' => '999999', 'effective_on' => '2026-12-01']); // future: ignored

    $result = app(EstimatorEngine::class)->calculate(EstimateInput::fromArray(DbFixture::inputArray()));

    expect($result->totalMin)->toBe(5_850_000)
        ->and($result->totalMax)->toBe(7_000_000)
        ->and($result->perSqftMin)->toBe(2720)
        ->and($result->perSqftMax)->toBe(3260);
});

it('is unpriced when no version is active', function (): void {
    $result = app(EstimatorEngine::class)->calculate(EstimateInput::fromArray(DbFixture::inputArray()));

    expect($result->priced)->toBeFalse()->and($result->unpricedReason)->toBe('no_active_rate_version');
});
