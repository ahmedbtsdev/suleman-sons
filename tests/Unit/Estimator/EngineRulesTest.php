<?php

declare(strict_types=1);

use App\Enums\AddonPricingType;
use App\Enums\RateUnit;
use App\Estimator\Data\AddonRateData;
use App\Estimator\Data\Catalog;
use App\Estimator\Data\LocationData;
use App\Estimator\Data\RateLineData;
use App\Estimator\DefaultEstimatorConfig;
use Brick\Math\BigDecimal;
use Tests\Unit\Estimator\Support\GoldenFixture;

// BACKEND-PLAN 16.2 tests 4-9 and 49-51 (engine side).

function d(string $v): BigDecimal
{
    return BigDecimal::of($v);
}

function stage(array $breakdown, string $key): ?array
{
    return collect($breakdown['stages'] ?? [])->firstWhere('stage', $key);
}

function addonLine(array $lines, string $key): ?array
{
    return collect($lines)->firstWhere('key', $key);
}

/** Rate lines for every stage at "standard". */
function standardLines(): array
{
    return [
        'foundation' => ['standard' => new RateLineData(RateUnit::SqftFootprint, d('500'), d('600'))],
        'red_structure' => ['standard' => new RateLineData(RateUnit::SqftCovered, d('1800'), d('2100'))],
        'grey_structure' => ['standard' => new RateLineData(RateUnit::SqftCovered, d('400'), d('500'))],
        'finishing' => ['standard' => new RateLineData(RateUnit::SqftCovered, d('1700'), d('2300'))],
    ];
}

// Test 4
it('applies the storey factor only to stages with applies_storey_factor, falling back to the highest key', function (): void {
    $catalog = GoldenFixture::catalog(['storeyFactors' => [1 => d('1.0'), 2 => d('1.0'), 3 => d('1.05')]]);
    $result = GoldenFixture::engine()->compute(GoldenFixture::input(['floors' => 4, 'mumty' => ['enabled' => false]]), $catalog);

    // F=4 is not defined: the highest defined key (3) gives 1.05.
    expect($result->breakdown['storey_factor'])->toBe(['F' => 4, 'f_F' => '1.05'])
        // red/grey apply the factor; the fixture foundation does not.
        ->and(stage($result->breakdown, 'red_structure')['f_s'])->toBe('1.05')
        ->and(stage($result->breakdown, 'grey_structure')['f_s'])->toBe('1.05')
        ->and(stage($result->breakdown, 'foundation')['f_s'])->toBe('1')
        // red: 4,000 × 1,800 × 1.05 = 7,560,000
        ->and(stage($result->breakdown, 'red_structure')['min'])->toBe('7560000')
        ->and(stage($result->breakdown, 'foundation')['min'])->toBe('500000');
});

// Test 5
it('gives no foundation line for additional_floor (excludes_foundation)', function (): void {
    $result = GoldenFixture::engine()->compute(
        GoldenFixture::input(['package' => 'additional_floor', 'existing_floors' => 1, 'mumty' => ['enabled' => false], 'addons' => []]),
        GoldenFixture::catalog(rateLines: standardLines()),
    );

    expect($result->priced)->toBeTrue()
        ->and(stage($result->breakdown, 'foundation'))->toBeNull()
        ->and(collect($result->money['stages'])->pluck('stage')->all())->toBe(['red_structure', 'grey_structure', 'finishing'])
        ->and(collect($result->scope)->firstWhere('stage', 'foundation')['status'])->toBe('not_included');
});

// Test 6
it('short-circuits to unpriced with the right reason', function (array $override, string $reason): void {
    $result = GoldenFixture::engine()->compute(GoldenFixture::input($override), GoldenFixture::catalog());

    expect($result->priced)->toBeFalse()
        ->and($result->unpricedReason)->toBe($reason)
        ->and($result->money)->toBeNull()
        ->and($result->areas['total_covered_sqft'])->toBe(2150)
        ->and($result->scope)->not->toBeEmpty();
})->with([
    'renovation package' => [['package' => 'renovation'], 'package_on_site'],
    'custom tier' => [['quality' => 'custom'], 'quality_custom'],
    'location on request' => [['location_id' => 2], 'location_on_request'],
]);

it('is unpriced with no_active_rate_version when the catalog has no version', function (): void {
    $catalog = GoldenFixture::catalog()->withVersion(null);
    $result = GoldenFixture::engine()->compute(GoldenFixture::input(), $catalog);

    expect($result->priced)->toBeFalse()->and($result->unpricedReason)->toBe('no_active_rate_version');
});

// Test 7
it('reports a missing rate line as missing_rate:{stage}:{tier}', function (): void {
    $lines = standardLines();
    unset($lines['grey_structure']);
    $result = GoldenFixture::engine()->compute(GoldenFixture::input(), GoldenFixture::catalog(rateLines: $lines));

    expect($result->priced)->toBeFalse()
        ->and($result->unpricedReason)->toBe('missing_rate:grey_structure:standard');
});

it('marks an unpriced add-on as Assessed on site and the estimate as partial', function (): void {
    $result = GoldenFixture::engine()->compute(
        GoldenFixture::input(['addons' => [['key' => 'boundary_wall_gate'], ['key' => 'car_porch']]]),
        GoldenFixture::catalog(),
    );

    expect($result->priced)->toBeTrue()
        ->and($result->partial)->toBeTrue()
        ->and(addonLine($result->addons, 'car_porch'))->toMatchArray(['status' => 'assessed_on_site', 'label' => 'Assessed on site', 'min' => null]);
});

// Test 8
it('costs 0 for an add-on included in the package and never adds requires_finishing add-ons to packages without finishing', function (): void {
    $rates = [
        'painting' => ['*' => new AddonRateData(AddonPricingType::LumpSum, null, null, true, ['new_house', 'complete_construction'])],
        'flooring' => ['*' => new AddonRateData(AddonPricingType::PerSqftCovered, d('100'), d('200'), true, ['complete_construction'])],
    ];
    $engine = GoldenFixture::engine();

    $complete = $engine->compute(
        GoldenFixture::input(['package' => 'complete_construction', 'addons' => [['key' => 'painting']]]),
        GoldenFixture::catalog(rateLines: standardLines(), addonRates: $rates),
    );
    expect(addonLine($complete->addons, 'painting'))->toMatchArray(['status' => 'included_in_package', 'label' => 'Included in package'])
        ->and($complete->partial)->toBeFalse()
        ->and($complete->money['addons_total'])->toBe(['min' => 0, 'max' => 0]);

    $red = $engine->compute(
        GoldenFixture::input(['package' => 'red_structure', 'addons' => [['key' => 'flooring']]]),
        GoldenFixture::catalog(rateLines: standardLines(), addonRates: $rates),
    );
    expect(addonLine($red->addons, 'flooring'))->toMatchArray(['status' => 'not_in_package', 'label' => 'Not part of Red Structure: priced separately'])
        ->and($red->money['addons_total'])->toBeNull()
        ->and($red->breakdown['addons_sum'])->toBe(['min' => '0', 'max' => '0']);
});

// Test 9
it('prices percent_of_stages, per_unit and per_sqft_input (basement)', function (): void {
    $rates = [
        'supervision' => ['*' => new AddonRateData(AddonPricingType::PercentOfStages, d('10'), d('12'))],
        'solar' => ['*' => new AddonRateData(AddonPricingType::PerUnit, d('150000'), d('200000'))],
        'basement' => ['*' => new AddonRateData(AddonPricingType::PerSqftInput, d('2500'), d('3200'))],
    ];
    $result = GoldenFixture::engine()->compute(
        GoldenFixture::input([
            'addons' => [['key' => 'supervision'], ['key' => 'solar', 'qty' => 5]],
            'basement' => ['enabled' => true, 'area_sqft' => 800],
        ]),
        GoldenFixture::catalog(addonRates: $rates),
    );

    // Stages 5,230,000 – 6,190,000 (example A): 10 % / 12 %.
    expect(addonLine($result->addons, 'supervision')['min']->toInt())->toBe(523000)
        ->and(addonLine($result->addons, 'supervision')['max']->toInt())->toBe(742800)
        ->and(addonLine($result->addons, 'solar')['min']->toInt())->toBe(750000)
        ->and(addonLine($result->addons, 'solar')['max']->toInt())->toBe(1000000)
        ->and(addonLine($result->addons, 'basement')['min']->toInt())->toBe(2000000)
        ->and(addonLine($result->addons, 'basement')['max']->toInt())->toBe(2560000)
        // The basement is not priced through stage rates: red still uses SUP = 2,150.
        ->and(stage($result->breakdown, 'red_structure')['Q'])->toBe('2150')
        ->and($result->areas['total_covered_sqft'])->toBe(2950);
});

it('applies the location multiplier and travel', function (): void {
    $catalog = GoldenFixture::catalog();
    $locations = $catalog->locations;
    $locations[1] = new LocationData(1, 'Gujranwala', d('1.1'), 10000, 20000, 1);
    $catalog = new Catalog($catalog->packages, $catalog->stages, $catalog->tiers, $catalog->addons, $locations,
        $catalog->presets, $catalog->standards, $catalog->version);

    $result = GoldenFixture::engine()->compute(GoldenFixture::input(), $catalog);

    // stages 5,230,000 × 1.1 = 5,753,000; add-on 250,000 × 1.1; travel 10,000.
    expect($result->breakdown['subtotal']['min'])->toBe('6038000');
});

// Test 49
it('prices only the new floors for additional_floor and divides per sq ft by T_new', function (): void {
    $result = GoldenFixture::engine()->compute(
        GoldenFixture::input([
            'package' => 'additional_floor', 'floors' => 2, 'existing_floors' => 1,
            'covered_per_floor_sqft' => 1000, 'mumty' => ['enabled' => false], 'addons' => [],
        ]),
        GoldenFixture::catalog(rateLines: standardLines(), versionOverrides: ['storeyFactors' => [1 => d('1.0'), 2 => d('1.02')]]),
    );

    expect(stage($result->breakdown, 'red_structure')['Q'])->toBe('1000')
        ->and(stage($result->breakdown, 'grey_structure')['Q'])->toBe('1000')
        ->and(stage($result->breakdown, 'finishing')['Q'])->toBe('1000')
        ->and(stage($result->breakdown, 'foundation'))->toBeNull()
        // Storey factor uses the total F = 2.
        ->and(stage($result->breakdown, 'red_structure')['f_s'])->toBe('1.02')
        ->and($result->areas['total_covered_sqft'])->toBe(2000)
        ->and($result->areas['new_covered_sqft'])->toBe(1000)
        ->and($result->breakdown['per_sqft']['area'])->toBe('1000')
        ->and($result->warnings)->toContain('assumed_one_new_floor');

    // (1,800 + 400 + 1,700) × 1.02 × 1,000 = 3,978,000; × 1.05 = 4,176,900 → floor 4,150,000 → /1,000 = 4,150.
    expect($result->totalMin)->toBe(4_150_000)
        ->and($result->perSqftMin)->toBe(4150);
});

// Test 50
it('de-duplicates boundary_wall and gate when boundary_wall_gate is selected', function (): void {
    $result = GoldenFixture::engine()->compute(
        GoldenFixture::input(['addons' => [['key' => 'boundary_wall_gate'], ['key' => 'boundary_wall'], ['key' => 'gate']]]),
        GoldenFixture::catalog(),
    );

    expect($result->warnings)->toContain('deduplicated:boundary_wall,gate')
        ->and($result->breakdown['addons_sum'])->toBe(['min' => '250000', 'max' => '350000'])
        ->and(addonLine($result->addons, 'boundary_wall')['status'])->toBe('deduplicated')
        ->and(addonLine($result->addons, 'gate')['status'])->toBe('deduplicated')
        ->and($result->partial)->toBeFalse()
        // All three stay listed as selected for the enquiry text.
        ->and(count($result->addons))->toBe(3);
});

it('prices boundary_wall alone as its own line', function (): void {
    $unpriced = GoldenFixture::engine()->compute(GoldenFixture::input(['addons' => [['key' => 'boundary_wall']]]), GoldenFixture::catalog());
    expect(addonLine($unpriced->addons, 'boundary_wall')['status'])->toBe('assessed_on_site')
        ->and($unpriced->partial)->toBeTrue()
        ->and($unpriced->warnings)->not->toContain('deduplicated:boundary_wall,gate');

    $rates = ['boundary_wall' => ['*' => new AddonRateData(AddonPricingType::LumpSum, d('100000'), d('150000'))]];
    $priced = GoldenFixture::engine()->compute(GoldenFixture::input(['addons' => [['key' => 'boundary_wall']]]), GoldenFixture::catalog(addonRates: $rates));
    expect(addonLine($priced->addons, 'boundary_wall'))->toMatchArray(['status' => 'priced'])
        ->and($priced->breakdown['addons_sum'])->toBe(['min' => '100000', 'max' => '150000']);
});

it('prices the basement add-on from basement.enabled without it in addons[] and never prices the mumty', function (): void {
    $rates = ['basement' => ['*' => new AddonRateData(AddonPricingType::PerSqftInput, d('2500'), d('3200'))]];
    $result = GoldenFixture::engine()->compute(
        GoldenFixture::input(['addons' => [['key' => 'mumty']], 'basement' => ['enabled' => true, 'area_sqft' => 1000]]),
        GoldenFixture::catalog(addonRates: $rates),
    );

    expect(collect($result->addons)->pluck('key')->all())->toBe(['basement'])
        ->and(addonLine($result->addons, 'basement')['min']->toInt())->toBe(2_500_000)
        ->and(addonLine($result->addons, 'mumty'))->toBeNull();

    $noRate = GoldenFixture::engine()->compute(
        GoldenFixture::input(['addons' => [], 'basement' => ['enabled' => true, 'area_sqft' => 1000]]),
        GoldenFixture::catalog(),
    );
    expect(addonLine($noRate->addons, 'basement')['status'])->toBe('assessed_on_site')
        ->and($noRate->partial)->toBeTrue();
});

// Test 51
it('lists unpriced items in money.excludes with a total label when partial, and none when complete', function (): void {
    $config = new DefaultEstimatorConfig(['show_prices' => true]);
    $engine = GoldenFixture::engine(['show_prices' => true]);

    $partial = $engine->compute(GoldenFixture::input(['addons' => [['key' => 'boundary_wall_gate'], ['key' => 'car_porch']]]), GoldenFixture::catalog());
    $public = $partial->toPublicArray($config);
    expect($public['prices_visible'])->toBeTrue()
        ->and($public['money']['excludes'])->toBe([['key' => 'car_porch', 'name' => 'Garage / car porch', 'status' => 'assessed_on_site']])
        ->and($public['money']['total']['label'])->toBe('Excludes items assessed on site: Garage / car porch');

    $complete = $engine->compute(GoldenFixture::input(), GoldenFixture::catalog())->toPublicArray($config);
    expect($complete['money']['excludes'])->toBe([])
        ->and($complete['money']['total']['label'])->toBeNull();
});

it('omits every money key from the public array when prices are hidden', function (): void {
    $result = GoldenFixture::engine()->compute(GoldenFixture::input(), GoldenFixture::catalog());

    $hidden = $result->toPublicArray(new DefaultEstimatorConfig(['show_prices' => false]));
    expect($hidden)->not->toHaveKey('money')
        ->and($hidden['prices_visible'])->toBeFalse()
        ->and($hidden)->toHaveKey('request_quote_message');

    $unverified = GoldenFixture::engine()->compute(GoldenFixture::input(), GoldenFixture::catalog(['isVerified' => false]));
    expect($unverified->toPublicArray(new DefaultEstimatorConfig(['show_prices' => true])))->not->toHaveKey('money');
});

it('warns when mumty or basement is enabled with no area', function (): void {
    $result = GoldenFixture::engine()->compute(
        GoldenFixture::input(['mumty' => ['enabled' => true, 'area_sqft' => 0], 'basement' => ['enabled' => true, 'area_sqft' => 0]]),
        GoldenFixture::catalog(),
    );

    expect($result->warnings)->toContain('mumty_area_missing')->toContain('basement_area_missing');
});
