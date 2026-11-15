<?php

declare(strict_types=1);

use App\Enums\EstimateSource;
use App\Estimator\EstimateInput;
use App\Estimator\EstimatorEngine;
use App\Models\Estimate;
use App\Models\EstimateDailyStat;
use App\Models\Lead;
use App\Services\Estimator\EstimateRecorder;
use App\Services\Estimator\EstimateStats;
use Tests\Unit\Estimator\Support\DbFixture;

// Test 53 (roll-up part, 7.10): estimates:rollup-daily then estimates:prune-orphans keeps the 90-day counts.

function makeEstimate(string $createdAt, EstimateSource $source = EstimateSource::Public, ?int $leadId = null): Estimate
{
    $input = EstimateInput::fromArray(DbFixture::inputArray());
    $result = app(EstimatorEngine::class)->calculate($input);
    $estimate = app(EstimateRecorder::class)->save($input, $result, $source, false, null, ['lead_id' => $leadId]);
    $estimate->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->save();

    return $estimate;
}

beforeEach(function (): void {
    DbFixture::seedConfig();
    DbFixture::version(['status' => 'active', 'effective_from' => now()->subYear()->toDateString()]);
});

it('53: rollup-daily followed by prune-orphans leaves the 90-day estimate counts unchanged', function (): void {
    $lead = Lead::factory()->create();

    makeEstimate(now()->subDays(80)->toDateTimeString());
    makeEstimate(now()->subDays(80)->toDateTimeString(), leadId: $lead->id);
    makeEstimate(now()->subDays(45)->toDateTimeString());
    makeEstimate(now()->subDays(40)->toDateTimeString(), EstimateSource::AdminTest);
    makeEstimate(now()->subDays(10)->toDateTimeString());
    makeEstimate(now()->subDays(1)->toDateTimeString());

    $from = now()->subDays(90);
    $to = now();

    $this->artisan('estimates:rollup-daily')->assertSuccessful();
    $before = EstimateStats::summary($from, $to);

    $this->artisan('estimates:prune-orphans')->assertSuccessful();
    $after = EstimateStats::summary($from, $to);

    expect($before)->toBe(['estimates' => 5, 'linked' => 1, 'priced' => 5])
        ->and($after)->toBe($before)
        ->and(Estimate::query()->count())->toBe(3) // the linked one and the two recent ones
        ->and(Estimate::query()->where('source', 'admin_test')->count())->toBe(0)
        ->and(EstimateDailyStat::query()->sum('estimates_count'))->toEqual(5);

    // Running both again changes nothing (pruned days are never re-rolled).
    $this->artisan('estimates:rollup-daily')->assertSuccessful();
    $this->artisan('estimates:prune-orphans')->assertSuccessful();
    expect(EstimateStats::summary($from, $to))->toBe($before);
});

it('skips the prune for days that were not rolled up yet', function (): void {
    $old = makeEstimate(now()->subDays(50)->toDateTimeString());

    $this->artisan('estimates:prune-orphans')->assertSuccessful();

    expect(Estimate::query()->find($old->id))->not->toBeNull();
});
