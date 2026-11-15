<?php

declare(strict_types=1);

namespace App\Estimator;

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
use App\Models\Addon;
use App\Models\ConstructionStage;
use App\Models\EstimateLocation;
use App\Models\MarlaStandard;
use App\Models\Material;
use App\Models\PlotPreset;
use App\Models\ProjectPackage;
use App\Models\QualityTier;
use App\Models\RateVersion;
use Carbon\CarbonInterface;

/**
 * Builds the immutable Catalog snapshot from the database. Raw column values are read (never casts
 * to float) and turned into BigDecimal.
 */
final class CatalogLoader
{
    public function load(?RateVersion $version, CarbonInterface $date, ?int $locationId = null): Catalog
    {
        $stages = [];
        $stageKeysById = [];
        foreach (ConstructionStage::query()->where('is_active', true)->orderBy('sort')->get() as $stage) {
            $stageKeysById[$stage->id] = $stage->key;
            $stages[$stage->key] = new StageData(
                id: $stage->id,
                key: $stage->key,
                name: (string) $stage->getTranslation('name', app()->getLocale()),
                sort: (int) $stage->sort,
                isPriced: (bool) $stage->is_priced,
                appliesStoreyFactor: (bool) $stage->applies_storey_factor,
                defaultUnit: RateUnit::tryFrom((string) $stage->getRawOriginal('default_rate_unit')) ?? RateUnit::SqftCovered,
            );
        }

        $packages = [];
        foreach (ProjectPackage::query()->where('is_active', true)->with('stages')->get() as $package) {
            $packages[$package->key] = new PackageData(
                id: $package->id,
                key: $package->key,
                name: (string) $package->getTranslation('name', app()->getLocale()),
                priceMode: PriceMode::from((string) $package->getRawOriginal('price_mode')),
                rateMultiplier: Dec::ofNullable($package->getRawOriginal('rate_multiplier')) ?? Dec::one(),
                excludesFoundation: (bool) $package->excludes_foundation,
                finishingDisplay: StageDisplay::from((string) $package->getRawOriginal('finishing_display')),
                greyDisplay: StageDisplay::tryFrom((string) $package->getRawOriginal('grey_display')) ?? StageDisplay::Included,
                stageKeys: $package->stages->where('is_active', true)->pluck('key')->values()->all(),
                enquiryType: (string) $package->enquiry_type,
                constructionTypeLabel: $package->construction_type_label,
            );
        }

        $tiers = [];
        foreach (QualityTier::query()->where('is_active', true)->get() as $tier) {
            $tiers[$tier->key] = new TierData(
                id: $tier->id,
                key: $tier->key,
                name: (string) $tier->getTranslation('name', app()->getLocale()),
                priceMode: PriceMode::from((string) $tier->getRawOriginal('price_mode')),
            );
        }

        $addons = [];
        foreach (Addon::query()->where('is_active', true)->orderBy('sort')->get() as $addon) {
            $addons[$addon->key] = new AddonData(
                id: $addon->id,
                key: $addon->key,
                name: (string) $addon->getTranslation('name', app()->getLocale()),
                inputType: AddonInputType::from((string) $addon->getRawOriginal('input_type')),
                requiresFinishing: (bool) $addon->requires_finishing,
                supersedes: array_values(array_map('strval', (array) ($addon->supersedes ?? []))),
                mapsToExtra: $addon->maps_to_extra,
                sort: (int) $addon->sort,
            );
        }

        $locations = [];
        foreach (EstimateLocation::query()->where('is_active', true)->get() as $location) {
            $locations[$location->id] = new LocationData(
                id: $location->id,
                label: (string) $location->getTranslation('label', app()->getLocale()),
                multiplier: Dec::ofNullable($location->getRawOriginal('multiplier')),
                travelMinPkr: $location->travel_min_pkr,
                travelMaxPkr: $location->travel_max_pkr,
                sort: (int) $location->sort,
            );
        }

        $presets = [];
        foreach (PlotPreset::query()->where('is_active', true)->get() as $preset) {
            $presets[$preset->id] = Dec::of($preset->getRawOriginal('marla_count'));
        }

        $standards = [];
        foreach (MarlaStandard::query()->where('is_active', true)->get() as $standard) {
            $standards[$standard->id] = Dec::of($standard->getRawOriginal('sqft_per_marla'));
        }

        $materialKeys = Material::query()->pluck('key', 'id')->map(fn ($k): string => (string) $k)->all();

        $versionData = $version === null ? null : self::versionData($version, $stageKeysById);

        if ($locationId === null) {
            $locationId = (new Catalog([], [], [], [], $locations, [], [], null))->defaultLocation()?->id;
        }
        $prices = ($versionData?->indexingEnabled ?? false) ? MaterialIndex::currentPrices($date, $locationId) : [];

        return new Catalog($packages, $stages, $tiers, $addons, $locations, $presets, $standards, $versionData, $prices, $materialKeys);
    }

    /**
     * @param  array<int, string>  $stageKeysById
     */
    public static function versionData(RateVersion $version, array $stageKeysById = []): RateVersionData
    {
        if ($stageKeysById === []) {
            $stageKeysById = ConstructionStage::query()->pluck('key', 'id')->all();
        }
        $tierKeysById = QualityTier::query()->pluck('key', 'id')->all();
        $addonKeysById = Addon::query()->pluck('key', 'id')->all();

        $rateLines = [];
        foreach ($version->rateLines()->get() as $line) {
            $stageKey = $stageKeysById[$line->construction_stage_id] ?? null;
            $tierKey = $tierKeysById[$line->quality_tier_id] ?? null;
            if ($stageKey === null || $tierKey === null) {
                continue;
            }
            $rateLines[$stageKey][$tierKey] = new RateLineData(
                unit: RateUnit::from((string) $line->getRawOriginal('unit')),
                min: Dec::ofNullable($line->getRawOriginal('rate_min')),
                max: Dec::ofNullable($line->getRawOriginal('rate_max')),
            );
        }

        $addonRates = [];
        foreach ($version->addonRates()->get() as $rate) {
            $addonKey = $addonKeysById[$rate->addon_id] ?? null;
            if ($addonKey === null) {
                continue;
            }
            $tierKey = $rate->quality_tier_id === null ? RateVersionData::ALL_TIERS : ($tierKeysById[$rate->quality_tier_id] ?? null);
            if ($tierKey === null) {
                continue;
            }
            $addonRates[$addonKey][$tierKey] = new AddonRateData(
                pricingType: AddonPricingType::from((string) $rate->getRawOriginal('pricing_type')),
                min: Dec::ofNullable($rate->getRawOriginal('rate_min')),
                max: Dec::ofNullable($rate->getRawOriginal('rate_max')),
                appliesLocation: (bool) $rate->applies_location,
                includedInPackages: array_values(array_map('strval', (array) ($rate->included_in_packages ?? []))),
            );
        }

        $weights = [];
        foreach ($version->materialWeights()->get() as $weight) {
            $stageKey = $stageKeysById[$weight->construction_stage_id] ?? null;
            if ($stageKey !== null) {
                $weights[$stageKey][(int) $weight->material_id] = Dec::of($weight->getRawOriginal('weight'));
            }
        }

        $storey = [];
        foreach ((array) ($version->storey_factors ?? []) as $floors => $factor) {
            $storey[(int) $floors] = Dec::of(is_float($factor) ? $factor : (string) $factor);
        }
        ksort($storey);

        $baseline = [];
        foreach ((array) ($version->material_baseline ?? []) as $materialId => $price) {
            if ($price !== null && $price !== '') {
                $baseline[(int) $materialId] = Dec::of(is_float($price) ? $price : (string) $price);
            }
        }

        return new RateVersionData(
            id: $version->id,
            code: (string) $version->code,
            isVerified: (bool) $version->is_verified,
            isPlaceholder: (bool) $version->is_placeholder,
            contingencyPct: Dec::of($version->getRawOriginal('contingency_pct') ?? '0'),
            taxEnabled: (bool) $version->tax_enabled,
            taxPct: Dec::of($version->getRawOriginal('tax_pct') ?? '0'),
            taxLabel: $version->tax_label,
            roundingStep: (int) $version->rounding_step_pkr,
            perSqftRounding: (int) $version->per_sqft_rounding,
            minSpreadPct: Dec::of($version->getRawOriginal('min_spread_pct') ?? '5'),
            storeyFactors: $storey,
            mumtyFactor: Dec::of($version->getRawOriginal('mumty_factor') ?? '1'),
            indexingEnabled: (bool) $version->material_indexing_enabled,
            indexCap: Dec::of($version->getRawOriginal('index_cap') ?? '0.25'),
            materialBaseline: $baseline,
            rateLines: $rateLines,
            addonRates: $addonRates,
            weights: $weights,
            currency: (string) ($version->currency ?: 'PKR'),
            status: (string) $version->getRawOriginal('status'),
        );
    }
}
