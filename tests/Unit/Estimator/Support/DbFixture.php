<?php

declare(strict_types=1);

namespace Tests\Unit\Estimator\Support;

use App\Models\Addon;
use App\Models\AddonRate;
use App\Models\ConstructionStage;
use App\Models\EstimateLocation;
use App\Models\MarlaStandard;
use App\Models\PlotPreset;
use App\Models\QualityTier;
use App\Models\RateLine;
use App\Models\RateVersion;
use Database\Seeders\ConstructionStageSeeder;
use Database\Seeders\EstimatorConfigSeeder;

/**
 * Database version of the 7.11 fixture: seeded config plus a rate version RV-TEST.
 */
final class DbFixture
{
    public static function seedConfig(): void
    {
        (new ConstructionStageSeeder)->run();
        (new EstimatorConfigSeeder)->run();
    }

    /**
     * The 7.11 input with the real database ids (auto-increments differ between tests).
     *
     * @return array<string, mixed>
     */
    public static function inputArray(): array
    {
        $data = GoldenFixture::inputArray();
        $data['plot']['preset_id'] = PlotPreset::query()->where('marla_count', '5.00')->value('id');
        $data['marla_standard']['standard_id'] = MarlaStandard::query()->where('sqft_per_marla', '225.00')->value('id');
        $data['location_id'] = EstimateLocation::query()->where('city', 'Gujranwala')->value('id');

        return $data;
    }

    /**
     * A version with lines for every stage × auto tier (golden standard rates for "standard").
     *
     * @param  array<string, mixed>  $attributes
     */
    public static function version(array $attributes = [], bool $withLines = true): RateVersion
    {
        $version = RateVersion::query()->create(array_merge([
            'name' => 'Test version',
            'code' => 'RV-TEST',
            'status' => 'draft',
            'effective_from' => '2026-11-20',
            'is_verified' => true,
            'is_placeholder' => true,
            'contingency_pct' => '5.00',
            'tax_enabled' => false,
            'rounding_step_pkr' => 50000,
            'per_sqft_rounding' => 10,
            'min_spread_pct' => '5.00',
            'storey_factors' => ['1' => '1.0', '2' => '1.0', '3' => '1.05', '4' => '1.08'],
            'mumty_factor' => '1.00',
            'material_indexing_enabled' => false,
            'index_cap' => '0.25',
        ], $attributes));

        if ($withLines) {
            self::lines($version);
        }

        return $version;
    }

    public static function lines(RateVersion $version): void
    {
        $stages = ConstructionStage::query()->pluck('id', 'key');
        $rates = [
            'foundation' => ['sqft_footprint', '500', '600'],
            'red_structure' => ['sqft_covered', '1800', '2100'],
            'grey_structure' => ['sqft_covered', '400', '500'],
            'finishing' => ['sqft_covered', '1700', '2300'],
        ];
        foreach (QualityTier::query()->where('price_mode', 'auto')->pluck('id') as $tierId) {
            foreach ($rates as $stage => [$unit, $min, $max]) {
                RateLine::query()->create([
                    'rate_version_id' => $version->id,
                    'construction_stage_id' => $stages[$stage],
                    'quality_tier_id' => $tierId,
                    'unit' => $unit,
                    'rate_min' => $min,
                    'rate_max' => $max,
                ]);
            }
        }

        AddonRate::query()->create([
            'rate_version_id' => $version->id,
            'addon_id' => Addon::query()->where('key', 'boundary_wall_gate')->value('id'),
            'quality_tier_id' => null,
            'pricing_type' => 'lump_sum',
            'rate_min' => '250000',
            'rate_max' => '350000',
        ]);
    }
}
