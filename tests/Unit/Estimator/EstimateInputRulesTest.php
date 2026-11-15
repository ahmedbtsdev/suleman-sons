<?php

declare(strict_types=1);

use App\Estimator\DefaultEstimatorConfig;
use App\Estimator\EstimateInput;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\Unit\Estimator\Support\DbFixture;

// The 7.4 validation contract shared with CalculateEstimateRequest (M7): tests 17 and 49 (validation part).

uses(RefreshDatabase::class);

beforeEach(fn () => DbFixture::seedConfig());

function estimatorErrors(array $overrides): array
{
    $data = array_replace(DbFixture::inputArray(), $overrides);

    return Validator::make($data, EstimateInput::rules(new DefaultEstimatorConfig, $data['package'] ?? null))->errors()->toArray();
}

it('accepts the golden input', function (): void {
    expect(estimatorErrors([]))->toBe([]);
});

it('rejects floors outside 1..max_floors', function (int $floors): void {
    expect(estimatorErrors(['floors' => $floors]))->toHaveKey('floors');
})->with([0, 5]);

it('allows dimensions mode without a marla standard and rejects an own standard of 50', function (): void {
    expect(estimatorErrors([
        'plot' => ['mode' => 'dimensions', 'length_ft' => 30, 'width_ft' => 60],
        'marla_standard' => null,
    ]))->toBe([]);

    expect(estimatorErrors(['marla_standard' => ['mode' => 'own', 'sqft_per_marla' => 50]]))->toHaveKey('marla_standard.sqft_per_marla');
});

it('requires existing_floors < floors for additional_floor and forbids it elsewhere', function (): void {
    expect(estimatorErrors(['package' => 'additional_floor', 'floors' => 2, 'existing_floors' => null]))->toHaveKey('existing_floors')
        ->and(estimatorErrors(['package' => 'additional_floor', 'floors' => 2, 'existing_floors' => 2]))->toHaveKey('existing_floors')
        ->and(estimatorErrors(['package' => 'additional_floor', 'floors' => 2, 'existing_floors' => 1]))->toBe([])
        ->and(estimatorErrors(['package' => 'grey_structure', 'existing_floors' => 1]))->toHaveKey('existing_floors');
});

it('rejects inactive add-ons (solar is inactive until Q9)', function (): void {
    expect(estimatorErrors(['addons' => [['key' => 'solar', 'qty' => 5]]]))->toHaveKey('addons.0.key');
});
