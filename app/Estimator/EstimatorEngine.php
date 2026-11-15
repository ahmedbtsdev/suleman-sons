<?php

declare(strict_types=1);

namespace App\Estimator;

use App\Enums\AddonPricingType;
use App\Enums\PriceMode;
use App\Enums\RateUnit;
use App\Enums\UnpricedReason;
use App\Estimator\Contracts\EstimatorConfig;
use App\Estimator\Data\AddonData;
use App\Estimator\Data\AddonRateData;
use App\Estimator\Data\Catalog;
use App\Estimator\Data\PackageData;
use App\Estimator\Data\RateVersionData;
use App\Estimator\Data\StageData;
use App\Estimator\Data\TierData;
use App\Estimator\Exceptions\InvalidEstimateInput;
use App\Models\RateVersion;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\CarbonInterface;

/**
 * The server-side estimate formula, exactly as BACKEND-PLAN 7.5 (steps 1-12; step 13, visibility, is
 * EstimateResult::pricesVisible()). docs/ESTIMATOR-FORMULA.md explains every step.
 *
 * calculate() resolves the rate version and loads the catalog from the database; compute() is pure
 * and is what the unit tests (golden examples 7.11) exercise.
 */
final class EstimatorEngine
{
    public const FLOOR_NAMES = ['Ground', 'First', 'Second', 'Third'];

    public function __construct(
        private readonly EstimatorConfig $config,
        private readonly RateResolver $resolver = new RateResolver,
        private readonly CatalogLoader $loader = new CatalogLoader,
    ) {}

    public static function version(): string
    {
        return (string) config('ss.estimator.engine_version', '1.0.0');
    }

    /**
     * Database path. $version forces a specific rate version (the admin test calculator may pick a
     * draft); otherwise the version in force on $date (default today, Asia/Karachi) is used.
     */
    public function calculate(EstimateInput $input, ?CarbonInterface $date = null, ?RateVersion $version = null): EstimateResult
    {
        $date ??= RateResolver::today();
        $version ??= $this->resolver->for($date);
        $catalog = $this->loader->load($version, $date, $input->locationId);

        return $this->compute($input, $catalog, $date->toDateString());
    }

    public function compute(EstimateInput $input, Catalog $catalog, ?string $date = null): EstimateResult
    {
        $package = $catalog->packages[$input->package]
            ?? throw new InvalidEstimateInput('package', 'Unknown or inactive package.');
        $tier = $catalog->tiers[$input->quality]
            ?? throw new InvalidEstimateInput('quality', 'Unknown or inactive quality tier.');
        $location = $input->locationId !== null
            ? ($catalog->locations[$input->locationId] ?? throw new InvalidEstimateInput('location_id', 'Unknown or inactive location.'))
            : $catalog->defaultLocation();
        $version = $catalog->version;

        $warnings = [];
        if ($package->key === 'additional_floor' && $input->existingFloors !== null && $input->existingFloors === $input->floors - 1) {
            // Q21: until the UI has an "existing floors" control the JS sends floors âˆ’ 1.
            $warnings[] = 'assumed_one_new_floor';
        }

        // Steps 1-2.
        $areas = AreaCalculator::calculate($input, $catalog, Dec::of($this->config->referenceMarlaSqft()), $version?->mumtyFactor ?? Dec::one());
        if ($input->mumtyEnabled && $areas->mumty->isZero()) {
            $warnings[] = 'mumty_area_missing';
        }
        if ($input->basementEnabled && $areas->basement->isZero()) {
            $warnings[] = 'basement_area_missing';
        }

        $selected = $this->selectedAddons($input, $catalog);
        $breakdown = [
            'engine_version' => self::version(),
            'date' => $date,
            'package' => $package->key,
            'quality' => $tier->key,
            'rate_version' => $version === null ? null : [
                'id' => $version->id, 'code' => $version->code, 'verified' => $version->isVerified, 'placeholder' => $version->isPlaceholder,
            ],
            'areas' => $areas->toBreakdown(),
        ];

        $base = [
            'areas' => $this->areasBlock($areas),
            'scope' => $this->scope($package, $catalog, $version, $tier, $areas),
            'areaValues' => $areas,
            'rateVersionId' => $version?->id,
            'rateVersionCode' => $version?->code,
            'rateVersionVerified' => $version?->isVerified ?? false,
            'rateVersionPlaceholder' => $version?->isPlaceholder ?? false,
            'packageId' => $package->id,
            'tierId' => $tier->id,
            'locationId' => $location?->id,
        ];

        $unpricedLines = array_map(fn (AddonData $a): array => $this->addonLine($a, 'selected'), $selected);

        // Step 3: rate version.
        if ($version === null) {
            return $this->unpriced(UnpricedReason::NoActiveRateVersion->value, $base, $unpricedLines, $warnings, $breakdown);
        }

        // Step 4: short-circuits.
        if ($package->priceMode === PriceMode::OnSite) {
            return $this->unpriced(UnpricedReason::PackageOnSite->value, $base, $unpricedLines, $warnings, $breakdown);
        }
        if ($tier->priceMode === PriceMode::OnSite) {
            return $this->unpriced(UnpricedReason::QualityCustom->value, $base, $unpricedLines, $warnings, $breakdown);
        }
        if ($location !== null && $location->multiplier === null) {
            return $this->unpriced(UnpricedReason::LocationOnRequest->value, $base, $unpricedLines, $warnings, $breakdown);
        }
        $multiplier = $location?->multiplier ?? Dec::one();

        // Step 6 (shared): storey factor for the total floors F.
        $storeyFactor = $version->storeyFactor($areas->floors);
        $breakdown['storey_factor'] = ['F' => $areas->floors, 'f_F' => Dec::str($storeyFactor)];

        // Steps 5, 7, 8: stage costs.
        $stageLines = [];
        $stagesMin = Dec::zero();
        $stagesMax = Dec::zero();
        foreach ($this->pricedStages($package, $catalog) as $stage) {
            $line = $version->rateLine($stage->key, $tier->key);
            if ($line === null || ! $line->isUsable()) {
                $reason = UnpricedReason::MissingRate->value.':'.$stage->key.':'.$tier->key;

                return $this->unpriced($reason, $base, $unpricedLines, $warnings, $breakdown);
            }

            $quantity = $this->quantity($line->unit, $areas);
            $f = $stage->appliesStoreyFactor ? $storeyFactor : Dec::one();
            $index = MaterialIndex::factor($version, $stage->key, $catalog->materialPrices, $catalog->materialKeys);
            array_push($warnings, ...$index['warnings']);
            $k = $index['k'];

            /** @var BigDecimal $rateMin */
            $rateMin = $line->min;
            /** @var BigDecimal $rateMax */
            $rateMax = $line->max;
            $min = $quantity->multipliedBy($rateMin)->multipliedBy($f)->multipliedBy($k)->multipliedBy($package->rateMultiplier);
            $max = $quantity->multipliedBy($rateMax)->multipliedBy($f)->multipliedBy($k)->multipliedBy($package->rateMultiplier);
            $stagesMin = $stagesMin->plus($min);
            $stagesMax = $stagesMax->plus($max);

            $stageLines[] = [
                'stage' => $stage, 'min' => $min, 'max' => $max,
                'breakdown' => [
                    'stage' => $stage->key,
                    'unit' => $line->unit->value,
                    'Q' => Dec::str($quantity),
                    'rate_min' => Dec::str($rateMin),
                    'rate_max' => Dec::str($rateMax),
                    'f_s' => Dec::str($f),
                    'k_s' => Dec::str($k),
                    'k_terms' => $index['terms'],
                    'k_clamped' => $index['clamped'],
                    'package_multiplier' => Dec::str($package->rateMultiplier),
                    'min' => Dec::str($min),
                    'max' => Dec::str($max),
                ],
            ];
        }
        $breakdown['stages'] = array_column($stageLines, 'breakdown');
        $breakdown['stages_sum'] = ['min' => Dec::str($stagesMin), 'max' => Dec::str($stagesMax)];

        // Step 9: add-ons.
        [$addonLines, $addonsMin, $addonsMax, $partial, $addonWarnings, $addonBreakdown] =
            $this->priceAddons($selected, $input, $package, $tier, $version, $areas, $multiplier, $stagesMin, $stagesMax);
        array_push($warnings, ...$addonWarnings);
        $breakdown['addons'] = $addonBreakdown;
        $breakdown['addons_sum'] = ['min' => Dec::str($addonsMin), 'max' => Dec::str($addonsMax)];

        // Step 10: location.
        $stagesLocMin = $stagesMin->multipliedBy($multiplier);
        $stagesLocMax = $stagesMax->multipliedBy($multiplier);
        $travelMin = Dec::of($location?->travelMinPkr ?? 0);
        $travelMax = Dec::of($location?->travelMaxPkr ?? 0);
        $subtotalMin = $stagesLocMin->plus($addonsMin)->plus($travelMin);
        $subtotalMax = $stagesLocMax->plus($addonsMax)->plus($travelMax);
        $breakdown['location'] = [
            'id' => $location?->id, 'multiplier' => Dec::str($multiplier),
            'travel_min' => Dec::str($travelMin), 'travel_max' => Dec::str($travelMax),
        ];
        $breakdown['stages_loc'] = ['min' => Dec::str($stagesLocMin), 'max' => Dec::str($stagesLocMax)];
        $breakdown['subtotal'] = ['min' => Dec::str($subtotalMin), 'max' => Dec::str($subtotalMax)];

        // Step 11: contingency and tax.
        $contMin = Dec::pct($subtotalMin, $version->contingencyPct);
        $contMax = Dec::pct($subtotalMax, $version->contingencyPct);
        $taxMin = $version->taxEnabled ? Dec::pct($subtotalMin->plus($contMin), $version->taxPct) : Dec::zero();
        $taxMax = $version->taxEnabled ? Dec::pct($subtotalMax->plus($contMax), $version->taxPct) : Dec::zero();
        $totalMin = $subtotalMin->plus($contMin)->plus($taxMin);
        $totalMax = $subtotalMax->plus($contMax)->plus($taxMax);
        $breakdown['contingency'] = ['pct' => Dec::str($version->contingencyPct), 'min' => Dec::str($contMin), 'max' => Dec::str($contMax)];
        $breakdown['tax'] = ['enabled' => $version->taxEnabled, 'pct' => Dec::str($version->taxPct), 'min' => Dec::str($taxMin), 'max' => Dec::str($taxMax)];
        $breakdown['total_unrounded'] = ['min' => Dec::str($totalMin), 'max' => Dec::str($totalMax)];

        // Step 12: rounding.
        $range = Rounding::totalRange($totalMin, $totalMax, $version->roundingStep, $version->minSpreadPct);
        $perSqftMin = Rounding::perSqft($range['min'], $areas->newTotal, $version->perSqftRounding);
        $perSqftMax = Rounding::perSqft($range['max'], $areas->newTotal, $version->perSqftRounding);
        $breakdown['rounding'] = [
            'step' => $version->roundingStep, 'min_spread_pct' => Dec::str($version->minSpreadPct),
            'min' => Dec::str($range['min']), 'max' => Dec::str($range['max']), 'widened' => $range['widened'],
        ];
        $breakdown['per_sqft'] = [
            'area' => Dec::str($areas->newTotal), 'step' => $version->perSqftRounding, 'min' => $perSqftMin, 'max' => $perSqftMax,
        ];

        $money = $this->moneyBlock($version, $stageLines, $multiplier, $addonLines, $contMin, $contMax, $taxMin, $taxMax,
            $travelMin, $travelMax, $range['min'], $range['max'], $perSqftMin, $perSqftMax, $partial);
        $breakdown['warnings'] = $warnings;

        return new EstimateResult(
            priced: true,
            partial: $partial,
            unpricedReason: null,
            areas: $base['areas'],
            scope: $base['scope'],
            addons: $addonLines,
            warnings: array_values(array_unique($warnings)),
            money: $money,
            breakdown: $breakdown,
            areaValues: $areas,
            rateVersionId: $version->id,
            rateVersionCode: $version->code,
            rateVersionVerified: $version->isVerified,
            rateVersionPlaceholder: $version->isPlaceholder,
            totalMin: $range['min']->toInt(),
            totalMax: $range['max']->toInt(),
            perSqftMin: $perSqftMin,
            perSqftMax: $perSqftMax,
            packageId: $package->id,
            tierId: $tier->id,
            locationId: $location?->id,
        );
    }

    /**
     * Selected add-ons in input order. basement.enabled implies the basement add-on; the mumty add-on
     * never produces a price line (its area is part of the covered area). Inactive keys are ignored.
     *
     * @return list<AddonData>
     */
    private function selectedAddons(EstimateInput $input, Catalog $catalog): array
    {
        $keys = $input->addonKeys();
        if ($input->basementEnabled && ! in_array('basement', $keys, true)) {
            $keys[] = 'basement';
        }
        if (! $input->basementEnabled) {
            $keys = array_values(array_filter($keys, fn (string $k): bool => $k !== 'basement'));
        }

        $selected = [];
        foreach ($keys as $key) {
            if ($key === 'mumty' || ! isset($catalog->addons[$key])) {
                continue;
            }
            $selected[] = $catalog->addons[$key];
        }

        return $selected;
    }

    /**
     * Stages priced by the package, in stage sort order (7.5 step 5).
     *
     * @return list<StageData>
     */
    private function pricedStages(PackageData $package, Catalog $catalog): array
    {
        return array_values(array_filter($catalog->orderedStages(), fn (StageData $stage): bool => $package->includesStage($stage->key)
            && $stage->isPriced
            && ! ($package->excludesFoundation && $stage->key === 'foundation')));
    }

    private function quantity(RateUnit $unit, Areas $areas): BigDecimal
    {
        return match ($unit) {
            RateUnit::SqftCovered => $areas->superstructure,
            RateUnit::SqftFootprint => $areas->footprint,
            RateUnit::MarlaPlot => $areas->marlaEff,
        };
    }

    /**
     * @param  list<AddonData>  $selected
     * @return array{0: list<array<string, mixed>>, 1: BigDecimal, 2: BigDecimal, 3: bool, 4: list<string>, 5: list<array<string, mixed>>}
     */
    private function priceAddons(array $selected, EstimateInput $input, PackageData $package, TierData $tier, RateVersionData $version,
        Areas $areas, BigDecimal $multiplier, BigDecimal $stagesMin, BigDecimal $stagesMax): array
    {
        $selectedKeys = array_map(fn (AddonData $a): string => $a->key, $selected);
        $warnings = [];

        // De-duplication before pricing (data-driven through addons.supersedes).
        $superseded = [];
        foreach ($selected as $addon) {
            $dropped = array_values(array_filter($addon->supersedes, fn (string $k): bool => in_array($k, $selectedKeys, true) && $k !== $addon->key));
            if ($dropped !== []) {
                $warnings[] = 'deduplicated:'.implode(',', $dropped);
                $superseded = array_merge($superseded, $dropped);
            }
        }

        $lines = [];
        $breakdown = [];
        $sumMin = Dec::zero();
        $sumMax = Dec::zero();
        $partial = false;

        foreach ($selected as $addon) {
            if (in_array($addon->key, $superseded, true)) {
                $lines[] = $this->addonLine($addon, 'deduplicated', null, null, 'Included in another selected item');
                $breakdown[] = ['key' => $addon->key, 'status' => 'deduplicated'];

                continue;
            }

            if ($addon->requiresFinishing && ! $package->includesFinishing()) {
                $lines[] = $this->addonLine($addon, 'not_in_package', null, null, 'Not part of '.$package->name.': priced separately');
                $breakdown[] = ['key' => $addon->key, 'status' => 'not_in_package'];

                continue;
            }

            $rate = $version->addonRate($addon->key, $tier->key);

            if ($rate !== null && in_array($package->key, $rate->includedInPackages, true)) {
                $lines[] = $this->addonLine($addon, 'included_in_package', Dec::zero(), Dec::zero(), 'Included in package');
                $breakdown[] = ['key' => $addon->key, 'status' => 'included_in_package', 'min' => '0', 'max' => '0'];

                continue;
            }

            $value = null;
            if ($rate !== null && $rate->min !== null) {
                $rateMin = $rate->min;
                $rateMax = $rate->max ?? $rate->min;
                $value = match ($rate->pricingType) {
                    AddonPricingType::LumpSum => [$rateMin, $rateMax],
                    AddonPricingType::PerSqftInput => $addon->key === 'basement'
                        ? [$areas->basement->multipliedBy($rateMin), $areas->basement->multipliedBy($rateMax)]
                        : null,
                    AddonPricingType::PerSqftCovered => [$areas->newTotal->multipliedBy($rateMin), $areas->newTotal->multipliedBy($rateMax)],
                    AddonPricingType::PerSqftPlot => [$areas->plotArea->multipliedBy($rateMin), $areas->plotArea->multipliedBy($rateMax)],
                    AddonPricingType::PerMarla => [$areas->marlaEff->multipliedBy($rateMin), $areas->marlaEff->multipliedBy($rateMax)],
                    AddonPricingType::PerUnit => ($qty = $input->addonQty($addon->key)) !== null
                        ? [Dec::of($qty)->multipliedBy($rateMin), Dec::of($qty)->multipliedBy($rateMax)]
                        : null,
                    AddonPricingType::PercentOfStages => [Dec::pct($stagesMin, $rateMin), Dec::pct($stagesMax, $rateMax)],
                };
                if ($value === null) {
                    $warnings[] = 'addon_input_missing:'.$addon->key;
                }
            }

            if ($value === null) {
                $partial = true;
                $lines[] = $this->addonLine($addon, 'assessed_on_site', null, null, 'Assessed on site');
                $breakdown[] = ['key' => $addon->key, 'status' => 'assessed_on_site'];

                continue;
            }

            /** @var AddonRateData $rate */
            $factor = $rate->appliesLocation ? $multiplier : Dec::one();
            $min = $value[0]->multipliedBy($factor);
            $max = $value[1]->multipliedBy($factor);
            $sumMin = $sumMin->plus($min);
            $sumMax = $sumMax->plus($max);
            $lines[] = $this->addonLine($addon, 'priced', $min, $max);
            $breakdown[] = [
                'key' => $addon->key, 'status' => 'priced', 'pricing_type' => $rate->pricingType->value,
                'rate_min' => Dec::str($rate->min), 'rate_max' => Dec::str($rate->max ?? $rate->min),
                'value_min' => Dec::str($value[0]), 'value_max' => Dec::str($value[1]),
                'location_factor' => Dec::str($factor), 'min' => Dec::str($min), 'max' => Dec::str($max),
            ];
        }

        return [$lines, $sumMin, $sumMax, $partial, $warnings, $breakdown];
    }

    /**
     * @return array<string, mixed>
     */
    private function addonLine(AddonData $addon, string $status, ?BigDecimal $min = null, ?BigDecimal $max = null, ?string $label = null): array
    {
        return [
            'key' => $addon->key,
            'name' => $addon->name,
            'status' => $status,
            'min' => $min,
            'max' => $max,
            'label' => $label,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $stageLines
     * @param  list<array<string, mixed>>  $addonLines
     * @return array<string, mixed>
     */
    private function moneyBlock(RateVersionData $version, array $stageLines, BigDecimal $multiplier, array $addonLines,
        BigDecimal $contMin, BigDecimal $contMax, BigDecimal $taxMin, BigDecimal $taxMax, BigDecimal $travelMin, BigDecimal $travelMax,
        BigDecimal $totalMin, BigDecimal $totalMax, int $perSqftMin, int $perSqftMax, bool $partial): array
    {
        $formatter = new MoneyFormatter($this->config->moneyFormat());

        $stages = [];
        $structureMin = $structureMax = $finishingMin = $finishingMax = null;
        foreach ($stageLines as $line) {
            /** @var StageData $stage */
            $stage = $line['stage'];
            $min = $line['min']->multipliedBy($multiplier);
            $max = $line['max']->multipliedBy($multiplier);
            $stages[] = ['stage' => $stage->key, 'name' => $stage->name, 'min' => Rounding::displayLine($min), 'max' => Rounding::displayLine($max)];
            if ($stage->key === 'finishing') {
                $finishingMin = ($finishingMin ?? Dec::zero())->plus($min);
                $finishingMax = ($finishingMax ?? Dec::zero())->plus($max);
            } else {
                $structureMin = ($structureMin ?? Dec::zero())->plus($min);
                $structureMax = ($structureMax ?? Dec::zero())->plus($max);
            }
        }

        $addonsMin = $addonsMax = null;
        $addons = [];
        $excludes = [];
        foreach ($addonLines as $line) {
            $addons[] = [
                'key' => $line['key'], 'name' => $line['name'], 'status' => $line['status'],
                'min' => $line['min'] === null ? null : Rounding::displayLine($line['min']),
                'max' => $line['max'] === null ? null : Rounding::displayLine($line['max']),
                'label' => $line['label'],
            ];
            if ($line['min'] !== null) {
                $addonsMin = ($addonsMin ?? Dec::zero())->plus($line['min']);
                $addonsMax = ($addonsMax ?? Dec::zero())->plus($line['max']);
            }
            if ($line['status'] === 'assessed_on_site') {
                $excludes[] = ['key' => $line['key'], 'name' => $line['name'], 'status' => 'assessed_on_site'];
            }
        }

        $range = fn (?BigDecimal $min, ?BigDecimal $max): ?array => $min === null || $max === null
            ? null
            : ['min' => Rounding::displayLine($min), 'max' => Rounding::displayLine($max)];

        return [
            'currency' => $version->currency,
            'stages' => $stages,
            'structure_total' => $range($structureMin, $structureMax),
            'finishing_total' => $range($finishingMin, $finishingMax),
            'addons_total' => $range($addonsMin, $addonsMax),
            'addons' => $addons,
            'travel' => $travelMin->isZero() && $travelMax->isZero() ? null : ['min' => Dec::toInt($travelMin), 'max' => Dec::toInt($travelMax)],
            'contingency' => ['pct' => Dec::json($version->contingencyPct), 'min' => Dec::toInt($contMin), 'max' => Dec::toInt($contMax)],
            'tax' => $version->taxEnabled
                ? ['pct' => Dec::json($version->taxPct), 'label' => $version->taxLabel, 'min' => Dec::toInt($taxMin), 'max' => Dec::toInt($taxMax)]
                : null,
            'total' => [
                'min' => $totalMin->toInt(),
                'max' => $totalMax->toInt(),
                'formatted' => $formatter->formatRange($totalMin, $totalMax),
                'formatted_short' => $formatter->shortRange($totalMin, $totalMax),
                'label' => $partial && $excludes !== []
                    ? 'Excludes items assessed on site: '.implode(', ', array_column($excludes, 'name'))
                    : null,
            ],
            'per_sqft' => ['min' => $perSqftMin, 'max' => $perSqftMax],
            'excludes' => $excludes,
            'rate_version' => $version->code,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function scope(PackageData $package, Catalog $catalog, ?RateVersionData $version, TierData $tier, Areas $areas): array
    {
        $scope = [];
        foreach ($catalog->orderedStages() as $stage) {
            $row = ['stage' => $stage->key, 'name' => $stage->name];
            if ($package->priceMode === PriceMode::OnSite) {
                $row['status'] = 'assessed_on_site';
            } elseif ($package->includesStage($stage->key) && ! ($package->excludesFoundation && $stage->key === 'foundation')) {
                $unit = $version?->rateLine($stage->key, $tier->key)?->unit ?? $stage->defaultUnit;
                $row['status'] = 'included';
                $row['area_sqft'] = $unit === RateUnit::MarlaPlot
                    ? Dec::json($areas->plotArea)
                    : Dec::json($this->quantity($unit, $areas));
            } elseif ($stage->key === 'grey_structure') {
                $row['status'] = $package->greyDisplay->value;
            } elseif ($stage->key === 'finishing') {
                $row['status'] = $package->finishingDisplay->value;
            } else {
                $row['status'] = 'not_included';
            }
            $scope[] = $row;
        }

        return $scope;
    }

    /**
     * @return array<string, mixed>
     */
    private function areasBlock(Areas $areas): array
    {
        $names = [];
        for ($i = 0; $i < $areas->floors; $i++) {
            $names[] = self::FLOOR_NAMES[$i] ?? 'Floor '.($i + 1);
        }

        return [
            'plot_area_sqft' => Dec::json($areas->plotArea),
            'marla_count' => Dec::json($areas->marlaCount ?? $areas->marlaEff->toScale(2, RoundingMode::HalfUp)),
            'sqft_per_marla' => Dec::json($areas->sqftPerMarla),
            'covered_per_floor_sqft' => Dec::json($areas->coveredPerFloor),
            'floors' => $areas->floors,
            'floor_names' => $names,
            'mumty_sqft' => Dec::json($areas->mumty),
            'basement_sqft' => Dec::json($areas->basement),
            'total_covered_sqft' => Dec::json($areas->total),
            'new_covered_sqft' => Dec::json($areas->newTotal),
        ];
    }

    /**
     * @param  array<string, mixed>  $base
     * @param  list<array<string, mixed>>  $addonLines
     * @param  list<string>  $warnings
     * @param  array<string, mixed>  $breakdown
     */
    private function unpriced(string $reason, array $base, array $addonLines, array $warnings, array $breakdown): EstimateResult
    {
        $breakdown['unpriced_reason'] = $reason;
        $breakdown['warnings'] = $warnings;

        return new EstimateResult(
            priced: false,
            partial: false,
            unpricedReason: $reason,
            areas: $base['areas'],
            scope: $base['scope'],
            addons: $addonLines,
            warnings: array_values(array_unique($warnings)),
            money: null,
            breakdown: $breakdown,
            areaValues: $base['areaValues'],
            rateVersionId: $base['rateVersionId'],
            rateVersionCode: $base['rateVersionCode'],
            rateVersionVerified: $base['rateVersionVerified'],
            rateVersionPlaceholder: $base['rateVersionPlaceholder'],
            packageId: $base['packageId'],
            tierId: $base['tierId'],
            locationId: $base['locationId'],
        );
    }
}
