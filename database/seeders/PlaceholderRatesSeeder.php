<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\RateVersionStatus;
use App\Estimator\RateResolver;
use App\Models\Addon;
use App\Models\AddonRate;
use App\Models\ConstructionStage;
use App\Models\Material;
use App\Models\MaterialPrice;
use App\Models\QualityTier;
use App\Models\RateLine;
use App\Models\RateVersion;
use App\Models\StageMaterialWeight;
use Illuminate\Database\Seeder;

/**
 * PLACEHOLDER — client to verify. Every value in this seeder is invented for testing only
 * (BACKEND-PLAN Appendix B). The version is is_placeholder=true and is_verified=false, so prices are
 * never shown publicly (7.9). Idempotent on the version code and natural keys.
 */
class PlaceholderRatesSeeder extends Seeder
{
    public const CODE = 'RV-PLACEHOLDER';

    public function run(): void
    {
        if (QualityTier::query()->count() === 0) {
            $this->call(EstimatorConfigSeeder::class);
        }

        $today = RateResolver::today()->toDateString();

        $version = RateVersion::query()->firstOrCreate(['code' => self::CODE], [
            'name' => 'PLACEHOLDER rates (client to verify)',
            'status' => RateVersionStatus::Active->value, // PLACEHOLDER — client to verify
            'effective_from' => $today,
            'is_verified' => false,
            'is_placeholder' => true,
            'currency' => 'PKR',
            'contingency_pct' => '5.00',          // PLACEHOLDER — client to verify
            'tax_enabled' => false,               // PLACEHOLDER — client to verify
            'tax_pct' => '0.00',
            'rounding_step_pkr' => 50000,         // PLACEHOLDER — client to verify
            'per_sqft_rounding' => 10,
            'min_spread_pct' => '5.00',
            'storey_factors' => ['1' => '1.00', '2' => '1.00', '3' => '1.05', '4' => '1.08'], // PLACEHOLDER — client to verify
            'mumty_factor' => '1.00',
            'material_indexing_enabled' => false,
            'index_cap' => '0.25',
            'notes' => 'PLACEHOLDER: client to verify. Invented for testing only (BACKEND-PLAN Appendix B).',
            'activated_at' => now(),
        ]);

        $this->materialPrices($today);
        $this->rateLines($version);
        $this->addonRates($version);
        $this->weights($version);

        // Baseline snapshot of the material prices (taken at activation, 7.6).
        if (empty($version->material_baseline)) {
            $baseline = [];
            foreach (Material::query()->with('latestPrice')->get() as $material) {
                if ($material->latestPrice !== null) {
                    $baseline[(string) $material->id] = $material->latestPrice->getRawOriginal('price');
                }
            }
            $version->forceFill(['material_baseline' => $baseline])->save();
        }
    }

    private function rateLines(RateVersion $version): void
    {
        $stages = ConstructionStage::query()->pluck('id', 'key');
        $tiers = QualityTier::query()->pluck('id', 'key');

        // stage => [unit, [tier => [min, max]]]  PLACEHOLDER — client to verify (every row)
        $lines = [
            'foundation' => ['sqft_footprint', [
                'economy' => ['450', '550'],   // PLACEHOLDER — client to verify
                'standard' => ['500', '600'],  // PLACEHOLDER — client to verify
                'premium' => ['600', '750'],   // PLACEHOLDER — client to verify
                'luxury' => ['750', '950'],    // PLACEHOLDER — client to verify
            ]],
            'red_structure' => ['sqft_covered', [
                'economy' => ['1600', '1900'],  // PLACEHOLDER — client to verify
                'standard' => ['1800', '2100'], // PLACEHOLDER — client to verify
                'premium' => ['2050', '2400'],  // PLACEHOLDER — client to verify
                'luxury' => ['2350', '2800'],   // PLACEHOLDER — client to verify
            ]],
            'grey_structure' => ['sqft_covered', [
                'economy' => ['350', '450'],   // PLACEHOLDER — client to verify
                'standard' => ['400', '500'],  // PLACEHOLDER — client to verify
                'premium' => ['480', '600'],   // PLACEHOLDER — client to verify
                'luxury' => ['580', '750'],    // PLACEHOLDER — client to verify
            ]],
            'finishing' => ['sqft_covered', [
                'economy' => ['1200', '1600'],  // PLACEHOLDER — client to verify
                'standard' => ['1700', '2300'], // PLACEHOLDER — client to verify
                'premium' => ['2500', '3400'],  // PLACEHOLDER — client to verify
                'luxury' => ['3600', '5000'],   // PLACEHOLDER — client to verify
            ]],
        ];
        // The Custom tier has no lines (on_site).

        foreach ($lines as $stageKey => [$unit, $byTier]) {
            foreach ($byTier as $tierKey => [$min, $max]) {
                RateLine::query()->updateOrCreate([
                    'rate_version_id' => $version->id,
                    'construction_stage_id' => $stages[$stageKey],
                    'quality_tier_id' => $tiers[$tierKey],
                ], [
                    'unit' => $unit,
                    'rate_min' => $min,
                    'rate_max' => $max,
                    'notes' => 'PLACEHOLDER: client to verify',
                ]);
            }
        }
    }

    private function addonRates(RateVersion $version): void
    {
        $addons = Addon::query()->pluck('id', 'key');
        $includedFinishing = ['new_house', 'complete_construction', 'commercial_construction', 'additional_floor'];

        // key => [pricing_type, min, max, included_in_packages, note]  PLACEHOLDER — client to verify (every row)
        $rates = [
            'boundary_wall_gate' => ['lump_sum', '250000', '350000', null, null],          // PLACEHOLDER — client to verify
            'basement' => ['per_sqft_input', '2500', '3200', null, null],                  // PLACEHOLDER — client to verify
            'car_porch' => ['lump_sum', null, null, null, 'Assessed on site (the porch is usually inside covered area)'],
            'architectural_design' => ['per_sqft_covered', '30', '60', null, null],         // PLACEHOLDER — client to verify
            'structural_drawings' => ['lump_sum', '40000', '80000', null, null],           // PLACEHOLDER — client to verify
            'flooring' => ['per_sqft_covered', null, null, $includedFinishing, '0 when included, otherwise assessed on site'],
            'painting' => ['per_sqft_covered', null, null, $includedFinishing, '0 when included, otherwise assessed on site'],
            'electrical' => ['lump_sum', null, null, null, 'Assessed on site'],
            'plumbing' => ['lump_sum', null, null, null, 'Assessed on site'],
            'ceiling' => ['lump_sum', null, null, null, 'Assessed on site'],
            'lighting' => ['lump_sum', null, null, null, 'Assessed on site'],
            'kitchen' => ['lump_sum', null, null, null, 'Assessed on site'],
            'bathrooms' => ['lump_sum', null, null, null, 'Assessed on site'],
            'boundary_wall' => ['lump_sum', null, null, null, 'Assessed on site'],
            'gate' => ['lump_sum', null, null, null, 'Assessed on site'],
            'other' => ['lump_sum', null, null, null, 'Assessed on site'],
            'solar' => ['per_unit', null, null, null, 'Inactive add-on (Q9)'],
            'underground_water_tank' => ['lump_sum', null, null, null, 'Inactive add-on (Q9)'],
        ];

        foreach ($rates as $key => [$type, $min, $max, $included, $note]) {
            if (! isset($addons[$key])) {
                continue;
            }
            // Tier NULL = all tiers. Looked up first because NULLs are distinct in the unique key.
            $rate = AddonRate::query()
                ->where('rate_version_id', $version->id)
                ->where('addon_id', $addons[$key])
                ->whereNull('quality_tier_id')
                ->first() ?? new AddonRate(['rate_version_id' => $version->id, 'addon_id' => $addons[$key]]);
            $rate->fill([
                'pricing_type' => $type,
                'rate_min' => $min,
                'rate_max' => $max,
                'applies_location' => true,
                'included_in_packages' => $included,
                'notes' => $note === null ? 'PLACEHOLDER: client to verify' : 'PLACEHOLDER: '.$note,
            ])->save();
        }
    }

    private function materialPrices(string $today): void
    {
        // PLACEHOLDER — client to verify (every price)
        $prices = ['bricks' => '15000', 'cement' => '1400', 'steel' => '250000', 'sand' => '6000', 'crush' => '12000'];

        foreach (Material::query()->whereIn('key', array_keys($prices))->get() as $material) {
            $exists = MaterialPrice::query()->where('material_id', $material->id)->where('is_placeholder', true)->exists();
            if (! $exists) {
                MaterialPrice::query()->create([
                    'material_id' => $material->id,
                    'estimate_location_id' => null,
                    'price' => $prices[$material->key],
                    'effective_on' => $today,
                    'source_note' => 'PLACEHOLDER: client to verify',
                    'is_placeholder' => true,
                ]);
            }
        }
    }

    private function weights(RateVersion $version): void
    {
        $stages = ConstructionStage::query()->pluck('id', 'key');
        $materials = Material::query()->pluck('id', 'key');

        // Used only if indexing is enabled.  PLACEHOLDER — client to verify (every weight)
        $weights = [
            'foundation' => ['steel' => '0.25', 'cement' => '0.20', 'crush' => '0.10', 'sand' => '0.05'],
            'red_structure' => ['steel' => '0.20', 'bricks' => '0.18', 'cement' => '0.12', 'sand' => '0.05', 'crush' => '0.05'],
            'grey_structure' => ['cement' => '0.30', 'sand' => '0.20'],
            'finishing' => [],
        ];

        foreach ($weights as $stageKey => $byMaterial) {
            foreach ($byMaterial as $materialKey => $weight) {
                StageMaterialWeight::query()->updateOrCreate([
                    'rate_version_id' => $version->id,
                    'construction_stage_id' => $stages[$stageKey],
                    'material_id' => $materials[$materialKey],
                ], ['weight' => $weight]);
            }
        }
    }
}
