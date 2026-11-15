<?php

declare(strict_types=1);

use App\Enums\RateVersionStatus;
use App\Models\ConstructionStage;
use App\Models\Material;
use App\Models\QualityTier;
use App\Models\RateLine;
use App\Models\RateVersion;
use App\Models\StageMaterialWeight;
use App\Services\Estimator\RateVersionException;
use App\Services\Estimator\RateVersionService;
use Database\Seeders\PlaceholderRatesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\Unit\Estimator\Support\DbFixture;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Carbon::setTestNow(Carbon::parse('2026-11-20 10:00:00', 'Asia/Karachi'));
    DbFixture::seedConfig();
});

afterEach(fn () => Carbon::setTestNow());

it('blocks activation of a version with a missing rate line, with a clear message', function (): void {
    $version = DbFixture::version(['effective_from' => '2026-11-25']);
    RateLine::query()->where('rate_version_id', $version->id)
        ->where('construction_stage_id', ConstructionStage::query()->where('key', 'grey_structure')->value('id'))
        ->where('quality_tier_id', QualityTier::query()->where('key', 'premium')->value('id'))
        ->delete();

    $service = new RateVersionService;

    try {
        $service->activate($version);
        $this->fail('Activation should have been refused.');
    } catch (RateVersionException $e) {
        expect($e->errors())->toContain('Missing rate line: Grey Structure × Premium (needed by New House, Grey Structure, Complete Construction, Commercial Construction, Additional Floor).');
    }

    expect($version->fresh()->status)->toBe(RateVersionStatus::Draft);
});

it('rejects invalid ranges, weights above 1 and an unconfirmed back-date', function (): void {
    $version = DbFixture::version(['effective_from' => '2026-11-01']);
    RateLine::query()->where('rate_version_id', $version->id)->limit(1)->update(['rate_min' => '700', 'rate_max' => '600']);
    $stage = ConstructionStage::query()->where('key', 'red_structure')->value('id');
    foreach (Material::query()->limit(3)->pluck('id') as $materialId) {
        StageMaterialWeight::query()->create(['rate_version_id' => $version->id, 'construction_stage_id' => $stage, 'material_id' => $materialId, 'weight' => '0.4']);
    }

    $errors = (new RateVersionService)->validateForActivation($version);

    expect(collect($errors)->contains(fn ($e) => str_starts_with($e, 'Invalid rate line:')))->toBeTrue()
        ->and(collect($errors)->contains(fn ($e) => str_contains($e, 'add up to 1.2')))->toBeTrue()
        ->and(collect($errors)->contains(fn ($e) => str_contains($e, 'is in the past')))->toBeTrue();
});

it('activates a draft, end-dates the previous version and snapshots the material baseline', function (): void {
    (new PlaceholderRatesSeeder)->run(); // RV-PLACEHOLDER active from today
    $placeholder = RateVersion::query()->where('code', 'RV-PLACEHOLDER')->firstOrFail();
    $draft = DbFixture::version(['effective_from' => '2026-12-01']);

    $active = (new RateVersionService)->activate($draft);

    expect($active->status)->toBe(RateVersionStatus::Active)
        ->and($active->material_baseline)->toHaveCount(5)
        ->and($placeholder->fresh()->effective_to->toDateString())->toBe('2026-11-30');
});

it('clones a version into an editable draft with all lines', function (): void {
    $source = DbFixture::version(['status' => 'active', 'effective_from' => '2026-11-01']);
    $copy = (new RateVersionService)->clone($source);

    expect($copy->status)->toBe(RateVersionStatus::Draft)
        ->and($copy->code)->toBe('RV-TEST-COPY')
        ->and($copy->is_verified)->toBeFalse()
        ->and($copy->rateLines()->count())->toBe($source->rateLines()->count())
        ->and($copy->addonRates()->count())->toBe(1)
        ->and($copy->effective_from->toDateString())->toBe('2026-11-21');
});

it('requires a note to verify and records who and when', function (): void {
    $version = DbFixture::version(['is_verified' => false]);
    $service = new RateVersionService;

    expect(fn () => $service->verify($version, '  '))->toThrow(RateVersionException::class);

    $service->verify($version, 'Confirmed by the client on call 2026-11-20');
    expect($version->fresh())
        ->is_verified->toBeTrue()
        ->is_placeholder->toBeFalse()
        ->verification_note->toBe('Confirmed by the client on call 2026-11-20')
        ->and($version->fresh()->verified_at)->not->toBeNull();
});

// BACKEND-PLAN 16.2 test 52.
it('lets exactly one of two concurrent overlapping activations succeed', function (): void {
    $a = DbFixture::version(['code' => 'RV-A', 'effective_from' => '2026-12-01']);
    $b = DbFixture::version(['code' => 'RV-B', 'effective_from' => '2026-12-01']);
    $service = new RateVersionService;

    $queries = [];
    DB::listen(function ($query) use (&$queries): void {
        $queries[] = strtolower($query->sql);
    });

    $outcomes = [];
    // The second activation runs inside the first one's transaction (the plan's allowed method).
    DB::transaction(function () use ($service, $a, $b, &$outcomes): void {
        $outcomes['a'] = rescue(fn () => $service->activate($a) !== null, false, false);
        $outcomes['b'] = rescue(fn () => $service->activate($b) !== null, false, false);
    });

    expect(array_values(array_filter($outcomes)))->toHaveCount(1)
        ->and($outcomes['a'])->toBeTrue()
        ->and($b->fresh()->status)->toBe(RateVersionStatus::Draft)
        ->and(RateVersion::query()->where('status', 'active')->count())->toBe(1)
        ->and(collect($queries)->contains(fn (string $sql) => str_contains($sql, 'for update')))->toBeTrue();

    try {
        $service->activate($b);
    } catch (RateVersionException $e) {
        expect($e->getMessage())->toContain('Overlaps the active version RV-A');
    }
});
