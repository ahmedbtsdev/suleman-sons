<?php

declare(strict_types=1);

namespace Tests\Unit\Estimator\Support;

use App\Enums\AddonInputType;
use App\Enums\AddonPricingType;
use App\Enums\PriceMode;
use App\Enums\RateUnit;
use App\Enums\StageDisplay;
use App\Estimator\Data\AddonData;
use App\Estimator\Data\AddonRateData;
use App\Estimator\Data\Catalog;
use App\Estimator\Data\LocationData;
use App\Estimator\Data\PackageData;
use App\Estimator\Data\RateLineData;
use App\Estimator\Data\RateVersionData;
use App\Estimator\Data\StageData;
use App\Estimator\Data\TierData;
use App\Estimator\DefaultEstimatorConfig;
use App\Estimator\EstimateInput;
use App\Estimator\EstimatorEngine;
use Brick\Math\BigDecimal;

/**
 * In-memory catalog for BACKEND-PLAN 7.11 (golden examples) and the engine unit tests.
 * Ids: steel = material 3. Location 1 = Gujranwala ×1.0, location 2 = on request.
 */
final class GoldenFixture
{
    public const STEEL = 3;

    public static function engine(array $config = []): EstimatorEngine
    {
        return new EstimatorEngine(new DefaultEstimatorConfig($config));
    }

    /**
     * @param  array<string, mixed>  $versionOverrides  named RateVersionData args to replace
     * @param  array<string, array<string, RateLineData>>|null  $rateLines
     * @param  array<string, array<string, AddonRateData>>|null  $addonRates
     */
    public static function catalog(array $versionOverrides = [], ?array $rateLines = null, ?array $addonRates = null, array $stageOverrides = [], array $materialPrices = []): Catalog
    {
        $d = fn (string $v): BigDecimal => BigDecimal::of($v);

        $stages = [
            'foundation' => new StageData(1, 'foundation', 'Foundation', 1, true, $stageOverrides['foundation']['storey'] ?? false, RateUnit::SqftFootprint),
            'red_structure' => new StageData(2, 'red_structure', 'Red Structure', 2, true, $stageOverrides['red_structure']['storey'] ?? true),
            'grey_structure' => new StageData(3, 'grey_structure', 'Grey Structure', 3, true, $stageOverrides['grey_structure']['storey'] ?? true),
            'finishing' => new StageData(4, 'finishing', 'Finishing', 4, true, $stageOverrides['finishing']['storey'] ?? true),
        ];

        $all = ['foundation', 'red_structure', 'grey_structure', 'finishing'];
        $packages = [
            'new_house' => new PackageData(1, 'new_house', 'New House', PriceMode::Auto, $d('1'), false, StageDisplay::Included, StageDisplay::Included, $all),
            'red_structure' => new PackageData(2, 'red_structure', 'Red Structure', PriceMode::Auto, $d('1'), false, StageDisplay::ArrangedSeparately, StageDisplay::ArrangedSeparately, ['foundation', 'red_structure']),
            'grey_structure' => new PackageData(3, 'grey_structure', 'Grey Structure', PriceMode::Auto, $d('1'), false, StageDisplay::ArrangedSeparately, StageDisplay::Included, ['foundation', 'red_structure', 'grey_structure']),
            'complete_construction' => new PackageData(4, 'complete_construction', 'Complete Construction', PriceMode::Auto, $d('1'), false, StageDisplay::Included, StageDisplay::Included, $all),
            'commercial_construction' => new PackageData(5, 'commercial_construction', 'Commercial Construction', PriceMode::Auto, $d('1.1'), false, StageDisplay::Included, StageDisplay::Included, $all),
            'renovation' => new PackageData(6, 'renovation', 'Renovation', PriceMode::OnSite, $d('1'), false, StageDisplay::AssessedOnSite, StageDisplay::Included, []),
            'additional_floor' => new PackageData(7, 'additional_floor', 'Additional Floor', PriceMode::Auto, $d('1'), true, StageDisplay::Included, StageDisplay::Included, ['red_structure', 'grey_structure', 'finishing']),
        ];

        $tiers = [
            'economy' => new TierData(1, 'economy', 'Economy'),
            'standard' => new TierData(2, 'standard', 'Standard'),
            'premium' => new TierData(3, 'premium', 'Premium'),
            'luxury' => new TierData(4, 'luxury', 'Luxury'),
            'custom' => new TierData(5, 'custom', 'Custom', PriceMode::OnSite),
        ];

        $addons = [];
        $sort = 0;
        foreach ([
            ['car_porch', 'Garage / car porch', AddonInputType::Toggle, false, []],
            ['mumty', 'Mumty', AddonInputType::ToggleArea, false, []],
            ['basement', 'Basement', AddonInputType::ToggleArea, false, []],
            ['boundary_wall_gate', 'Boundary wall & gate', AddonInputType::Toggle, false, ['boundary_wall', 'gate']],
            ['architectural_design', 'Architectural design', AddonInputType::MultiSelectItem, false, []],
            ['structural_drawings', 'Structural drawings', AddonInputType::MultiSelectItem, false, []],
            ['flooring', 'Flooring', AddonInputType::MultiSelectItem, true, []],
            ['painting', 'Painting', AddonInputType::MultiSelectItem, true, []],
            ['boundary_wall', 'Boundary wall', AddonInputType::MultiSelectItem, false, []],
            ['gate', 'Gate', AddonInputType::MultiSelectItem, false, []],
            ['solar', 'Solar system', AddonInputType::ToggleQty, false, []],
            ['supervision', 'Supervision', AddonInputType::MultiSelectItem, false, []],
        ] as [$key, $name, $type, $requiresFinishing, $supersedes]) {
            $sort++;
            $addons[$key] = new AddonData($sort, $key, $name, $type, $requiresFinishing, $supersedes, null, $sort);
        }

        $locations = [
            1 => new LocationData(1, 'Gujranwala', $d('1.0000'), null, null, 1),
            2 => new LocationData(2, 'Elsewhere in Punjab', null, null, null, 2),
        ];

        $rateLines ??= [
            'foundation' => ['standard' => new RateLineData(RateUnit::SqftFootprint, $d('500'), $d('600'))],
            'red_structure' => ['standard' => new RateLineData(RateUnit::SqftCovered, $d('1800'), $d('2100'))],
            'grey_structure' => ['standard' => new RateLineData(RateUnit::SqftCovered, $d('400'), $d('500'))],
            'finishing' => ['standard' => new RateLineData(RateUnit::SqftCovered, $d('1700'), $d('2300'))],
        ];

        $addonRates ??= [
            'boundary_wall_gate' => ['*' => new AddonRateData(AddonPricingType::LumpSum, $d('250000'), $d('350000'))],
        ];

        $args = array_merge([
            'id' => 1,
            'code' => 'RV-TEST',
            'isVerified' => true,
            'isPlaceholder' => true,
            'contingencyPct' => $d('5'),
            'taxEnabled' => false,
            'taxPct' => $d('0'),
            'taxLabel' => null,
            'roundingStep' => 50000,
            'perSqftRounding' => 10,
            'minSpreadPct' => $d('5'),
            'storeyFactors' => [1 => $d('1.0'), 2 => $d('1.0'), 3 => $d('1.05'), 4 => $d('1.08')],
            'mumtyFactor' => $d('1.0'),
            'indexingEnabled' => false,
            'indexCap' => $d('0.25'),
            'materialBaseline' => [self::STEEL => $d('250000')],
            'rateLines' => $rateLines,
            'addonRates' => $addonRates,
            'weights' => [],
        ], $versionOverrides);

        $version = new RateVersionData(...$args);

        return new Catalog(
            packages: $packages,
            stages: $stages,
            tiers: $tiers,
            addons: $addons,
            locations: $locations,
            presets: [1 => $d('3'), 2 => $d('5'), 3 => $d('7'), 4 => $d('10'), 5 => $d('20')],
            standards: [1 => $d('225'), 2 => $d('272.25')],
            version: $version,
            materialPrices: $materialPrices,
            materialKeys: [1 => 'bricks', 2 => 'cement', self::STEEL => 'steel', 4 => 'sand', 5 => 'crush'],
        );
    }

    /** Example B: indexing on, steel weight 0.25 on red only, steel now 275,000 (+10 %). */
    public static function catalogB(): Catalog
    {
        return self::catalog(
            versionOverrides: [
                'indexingEnabled' => true,
                'weights' => ['red_structure' => [self::STEEL => BigDecimal::of('0.25')]],
            ],
            materialPrices: [self::STEEL => BigDecimal::of('275000')],
        );
    }

    /**
     * The 7.11 input: 5 marla preset, standard 225, floors 2, covered 1,000, mumty 150, no basement,
     * add-on boundary_wall_gate, package grey_structure, tier standard, Gujranwala.
     *
     * @param  array<string, mixed>  $overrides
     */
    public static function input(array $overrides = []): EstimateInput
    {
        $data = array_replace_recursive(self::inputArray(), $overrides);
        if (array_key_exists('addons', $overrides)) {
            $data['addons'] = $overrides['addons']; // lists are replaced, not merged
        }

        return EstimateInput::fromArray($data);
    }

    /**
     * @return array<string, mixed>
     */
    public static function inputArray(): array
    {
        return [
            'package' => 'grey_structure',
            'plot' => ['mode' => 'preset', 'preset_id' => 2, 'value' => 5, 'length_ft' => null, 'width_ft' => null],
            'marla_standard' => ['mode' => 'standard', 'standard_id' => 1, 'sqft_per_marla' => null],
            'floors' => 2,
            'existing_floors' => null,
            'covered_per_floor_sqft' => 1000,
            'mumty' => ['enabled' => true, 'area_sqft' => 150],
            'basement' => ['enabled' => false, 'area_sqft' => null],
            'rooms' => ['bedrooms' => 4, 'bathrooms' => 4, 'kitchens' => 1, 'living' => 1],
            'roof_type' => 'Flat slab',
            'quality' => 'standard',
            'addons' => [['key' => 'boundary_wall_gate']],
            'location_id' => 1,
            'locale' => 'en',
        ];
    }
}
