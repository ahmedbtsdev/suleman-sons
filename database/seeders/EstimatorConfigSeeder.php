<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Addon;
use App\Models\ConstructionStage;
use App\Models\EstimateLocation;
use App\Models\MarlaStandard;
use App\Models\Material;
use App\Models\PlotPreset;
use App\Models\ProjectPackage;
use App\Models\QualityTier;
use Illuminate\Database\Seeder;

/**
 * Estimator configuration (BACKEND-PLAN 7.2, 7.3, A.6b, 16.3 item 9): packages + stage map, tiers +
 * swatches, plot presets, marla standards, locations, add-ons and materials. Idempotent on natural
 * keys. Requires ConstructionStageSeeder.
 */
class EstimatorConfigSeeder extends Seeder
{
    public function run(): void
    {
        if (ConstructionStage::query()->count() === 0) {
            $this->call(ConstructionStageSeeder::class);
        }

        $this->packages();
        $this->tiers();
        $this->plotPresets();
        $this->marlaStandards();
        $this->locations();
        $this->addons();
        $this->materials();
    }

    private function packages(): void
    {
        $all = ['foundation', 'red_structure', 'grey_structure', 'finishing'];
        $packages = [
            // key, name, enquiry_type, construction_type_label, price_mode, multiplier, excludes_foundation, finishing, grey, stages
            ['new_house', 'New House', 'New House', 'Complete construction', 'auto', '1.0000', false, 'included', 'included', $all],
            ['red_structure', 'Red Structure', 'Red Structure', 'Red structure', 'auto', '1.0000', false, 'arranged_separately', 'arranged_separately', ['foundation', 'red_structure']],
            ['grey_structure', 'Grey Structure', 'Grey Structure', 'Grey structure', 'auto', '1.0000', false, 'arranged_separately', 'included', ['foundation', 'red_structure', 'grey_structure']],
            ['complete_construction', 'Complete Construction', 'Complete Construction', 'Complete construction', 'auto', '1.0000', false, 'included', 'included', $all],
            // PLACEHOLDER — client to verify: commercial multiplier 1.1000
            ['commercial_construction', 'Commercial Construction', 'Commercial Construction', null, 'auto', '1.1000', false, 'included', 'included', $all],
            ['renovation', 'Renovation', 'Renovation & Remodeling', null, 'on_site', null, false, 'assessed_on_site', 'included', []],
            ['additional_floor', 'Additional Floor', 'Additional Floor', null, 'auto', '1.0000', true, 'included', 'included', ['red_structure', 'grey_structure', 'finishing']],
        ];

        $stageIds = ConstructionStage::query()->pluck('id', 'key');
        foreach ($packages as $sort => [$key, $name, $enquiry, $ctype, $mode, $multiplier, $excludesFoundation, $finishing, $grey, $stages]) {
            $package = ProjectPackage::query()->updateOrCreate(['key' => $key], [
                'name' => ['en' => $name],
                'enquiry_type' => $enquiry,
                'construction_type_label' => $ctype,
                'price_mode' => $mode,
                'rate_multiplier' => $multiplier,
                'excludes_foundation' => $excludesFoundation,
                'finishing_display' => $finishing,
                'grey_display' => $grey,
                'sort' => $sort + 1,
                'is_active' => true,
            ]);
            $package->stages()->sync(collect($stages)->map(fn (string $k) => $stageIds[$k])->all());
        }
    }

    private function tiers(): void
    {
        $timber = 'repeating-linear-gradient(95deg,var(--gold-brass) 0 3px,var(--gold) 3px 7px)';
        $tiers = [
            ['economy', 'Economy', 'auto', [
                ['var(--paper)', 'Plain plaster'], ['var(--concrete)', 'Cement floor'], ['var(--sage)', 'Basic paint'],
            ]],
            ['standard', 'Standard', 'auto', [
                ['var(--paper-warm)', 'Fine plaster'],
                ['linear-gradient(90deg,var(--white) 48%,var(--concrete-shade) 48% 52%,var(--white) 52%)', 'Porcelain'],
                ['var(--sage)', 'Emulsion'],
            ]],
            ['premium', 'Premium', 'auto', [
                ['var(--paper-warm)', 'Fine plaster'],
                ['linear-gradient(135deg,var(--white),var(--concrete-shade))', 'Porcelain / marble'],
                [$timber, 'Timber'],
            ]],
            ['luxury', 'Luxury', 'auto', [
                ['linear-gradient(135deg,var(--concrete),var(--concrete-dark))', 'Stone'],
                [$timber, 'Timber'],
                ['radial-gradient(circle at 35% 35%,var(--gold-light),var(--gold-deep))', 'Brass fittings'],
            ]],
            ['custom', 'Custom', 'on_site', [
                ['var(--paper)', 'Your choice'], ['var(--white)', 'Your choice'], ['var(--sage)', 'Your choice'],
            ]],
        ];

        foreach ($tiers as $sort => [$key, $name, $mode, $swatches]) {
            QualityTier::query()->updateOrCreate(['key' => $key], [
                'name' => ['en' => $name],
                'price_mode' => $mode,
                'swatches' => array_map(fn (array $s): array => ['css_background' => $s[0], 'label' => $s[1]], $swatches),
                'sort' => $sort + 1,
                'is_active' => true,
            ]);
        }
    }

    private function plotPresets(): void
    {
        $presets = [['3 Marla', '3', false], ['5 Marla', '5', false], ['7 Marla', '7', false], ['10 Marla', '10', false], ['1 Kanal', '20', true]];
        foreach ($presets as $sort => [$label, $marla, $isKanal]) {
            $preset = PlotPreset::query()->where('marla_count', $marla)->where('is_kanal', $isKanal)->first() ?? new PlotPreset;
            $preset->fill([
                'label' => ['en' => $label],
                'marla_count' => $marla,
                'is_kanal' => $isKanal,
                'sort' => $sort + 1,
                'is_active' => true,
            ])->save();
        }
    }

    private function marlaStandards(): void
    {
        // Neither is the default: the user must choose, as today.
        foreach ([['225.00', '225 sq ft per marla'], ['272.25', '272.25 sq ft per marla']] as $sort => [$sqft, $label]) {
            MarlaStandard::query()->updateOrCreate(['sqft_per_marla' => $sqft], [
                'label' => ['en' => $label],
                'is_default' => false,
                'sort' => $sort + 1,
                'is_active' => true,
            ]);
        }
    }

    private function locations(): void
    {
        $locations = [
            ['Gujranwala', 'Gujranwala', '1.0000'],
            // A null multiplier means "on request / we will confirm" (7.5 step 4, reason location_on_request).
            ['Punjab', 'Elsewhere in Punjab', null],
        ];
        foreach ($locations as $sort => [$city, $label, $multiplier]) {
            $location = EstimateLocation::query()->where('city', $city)->whereNull('area')->first() ?? new EstimateLocation;
            $location->fill([
                'city' => $city,
                'area' => null,
                'label' => ['en' => $label],
                'multiplier' => $multiplier,
                'travel_min_pkr' => null,
                'travel_max_pkr' => null,
                'is_serviceable' => true,
                'sort' => $sort + 1,
                'is_active' => true,
            ])->save();
        }
    }

    private function addons(): void
    {
        $addons = [
            // key, name, input_type, step, unit_label, requires_finishing, supersedes, is_active
            ['car_porch', 'Garage / car porch', 'toggle', 'building_details', null, false, null, true],
            ['mumty', 'Mumty', 'toggle_area', 'building_details', 'sq ft', false, null, true],
            ['basement', 'Basement', 'toggle_area', 'building_details', 'sq ft', false, null, true],
            ['boundary_wall_gate', 'Boundary wall & gate', 'toggle', 'building_details', null, false, ['boundary_wall', 'gate'], true],
            ['architectural_design', 'Architectural design', 'multi_select_item', 'additional_requirements', null, false, null, true],
            ['structural_drawings', 'Structural drawings', 'multi_select_item', 'additional_requirements', null, false, null, true],
            ['electrical', 'Electrical', 'multi_select_item', 'additional_requirements', null, false, null, true],
            ['plumbing', 'Plumbing', 'multi_select_item', 'additional_requirements', null, false, null, true],
            ['flooring', 'Flooring', 'multi_select_item', 'additional_requirements', null, true, null, true],
            ['ceiling', 'Ceiling', 'multi_select_item', 'additional_requirements', null, true, null, true],
            ['lighting', 'Lighting', 'multi_select_item', 'additional_requirements', null, true, null, true],
            ['kitchen', 'Kitchen', 'multi_select_item', 'additional_requirements', null, true, null, true],
            ['bathrooms', 'Bathrooms', 'multi_select_item', 'additional_requirements', null, true, null, true],
            ['painting', 'Painting', 'multi_select_item', 'additional_requirements', null, true, null, true],
            ['boundary_wall', 'Boundary wall', 'multi_select_item', 'additional_requirements', null, false, null, true],
            ['gate', 'Gate', 'multi_select_item', 'additional_requirements', null, false, null, true],
            ['other', 'Other', 'multi_select_item', 'additional_requirements', null, false, null, true],
            // Inactive until the client enables them (Q9).
            ['solar', 'Solar system', 'toggle_qty', 'additional_requirements', 'kW', false, null, false],
            ['underground_water_tank', 'Underground water tank', 'toggle', 'additional_requirements', null, false, null, false],
        ];

        foreach ($addons as $sort => [$key, $name, $type, $step, $unit, $requiresFinishing, $supersedes, $active]) {
            $addon = Addon::query()->firstOrNew(['key' => $key]);
            $addon->fill([
                'name' => ['en' => $name],
                'input_type' => $type,
                'step' => $step,
                'unit_label' => $unit,
                'maps_to_extra' => $name,
                'requires_finishing' => $requiresFinishing,
                'supersedes' => $supersedes,
                'sort' => $sort + 1,
            ]);
            if (! $addon->exists) {
                $addon->is_active = $active; // never re-deactivate something an admin enabled
            }
            $addon->save();
        }
    }

    private function materials(): void
    {
        $materials = [
            ['bricks', 'Bricks', 'per 1,000 bricks'],
            ['cement', 'Cement', 'per 50 kg bag'],
            ['steel', 'Steel', 'per ton'],
            ['sand', 'Sand', 'per 100 cft'],
            ['crush', 'Crush', 'per 100 cft'],
        ];
        foreach ($materials as $sort => [$key, $name, $unit]) {
            Material::query()->updateOrCreate(['key' => $key], [
                'name' => ['en' => $name],
                'unit' => ['en' => $unit],
                'sort' => $sort + 1,
            ]);
        }
    }
}
