<?php

declare(strict_types=1);

namespace App\Estimator;

use App\Estimator\Data\Catalog;
use App\Estimator\Exceptions\InvalidEstimateInput;
use Brick\Math\BigDecimal;

/**
 * Steps 1 and 2 of the formula (BACKEND-PLAN 7.5): marla size, plot area and the covered areas.
 * The total covered area T is identical to the site JS: cov × floors + mumty + basement.
 */
final class AreaCalculator
{
    public const KANAL_IN_MARLA = 20;

    /** A = M × S_m */
    public static function plotAreaFromMarla(BigDecimal|int|string $marla, BigDecimal|int|string $sqftPerMarla): BigDecimal
    {
        return Dec::of($marla)->multipliedBy(Dec::of($sqftPerMarla));
    }

    /** M = kanal × 20 */
    public static function kanalToMarla(BigDecimal|int|string $kanal): BigDecimal
    {
        return Dec::of($kanal)->multipliedBy(self::KANAL_IN_MARLA);
    }

    /** A = L × W */
    public static function plotAreaFromDimensions(BigDecimal|int|string $lengthFt, BigDecimal|int|string $widthFt): BigDecimal
    {
        return Dec::of($lengthFt)->multipliedBy(Dec::of($widthFt));
    }

    /** T = C × F + Mu + B (the JS total()). */
    public static function totalCovered(BigDecimal|int|string $coveredPerFloor, int $floors, BigDecimal|int|string $mumty = 0, BigDecimal|int|string $basement = 0): BigDecimal
    {
        return Dec::of($coveredPerFloor)->multipliedBy($floors)->plus(Dec::of($mumty))->plus(Dec::of($basement));
    }

    /**
     * Resolve every area of 7.5 steps 1-2 for an input.
     *
     * @param  BigDecimal  $referenceMarlaSqft  EstimatorSettings.reference_marla_sqft (dimensions mode)
     * @param  BigDecimal  $mumtyFactor  rate_version.mumty_factor (1.0 when no version)
     */
    public static function calculate(EstimateInput $input, Catalog $catalog, BigDecimal $referenceMarlaSqft, BigDecimal $mumtyFactor): Areas
    {
        // Step 1: marla size and plot area.
        $marlaCount = null;
        if ($input->plotMode === 'dimensions') {
            $sqftPerMarla = $referenceMarlaSqft;
            if ($input->lengthFt === null || $input->widthFt === null) {
                throw new InvalidEstimateInput('plot', 'Length and width are required in dimensions mode.');
            }
            $plotArea = self::plotAreaFromDimensions($input->lengthFt, $input->widthFt);
        } else {
            $sqftPerMarla = self::sqftPerMarla($input, $catalog);
            $marlaCount = match ($input->plotMode) {
                'preset' => $catalog->presets[$input->presetId ?? 0]
                    ?? throw new InvalidEstimateInput('plot.preset_id', 'Unknown plot preset.'),
                'custom_marla' => Dec::of($input->plotValue ?? throw new InvalidEstimateInput('plot.value', 'Plot size is required.')),
                'custom_kanal' => self::kanalToMarla($input->plotValue ?? throw new InvalidEstimateInput('plot.value', 'Plot size is required.')),
                default => throw new InvalidEstimateInput('plot.mode', 'Unknown plot mode.'),
            };
            $plotArea = self::plotAreaFromMarla($marlaCount, $sqftPerMarla);
        }
        $marlaEff = $marlaCount ?? Dec::div($plotArea, $sqftPerMarla);

        // Step 2: areas.
        $covered = Dec::of($input->coveredPerFloorSqft);
        $floors = $input->floors;
        $newFloors = $input->package === 'additional_floor' && $input->existingFloors !== null
            ? $floors - $input->existingFloors
            : $floors;
        $mumty = $input->mumtyEnabled ? Dec::of($input->mumtyAreaSqft ?? 0) : Dec::zero();
        $basement = $input->basementEnabled ? Dec::of($input->basementAreaSqft ?? 0) : Dec::zero();

        $superstructure = $covered->multipliedBy($newFloors)->plus($mumty->multipliedBy($mumtyFactor));
        $total = self::totalCovered($covered, $floors, $mumty, $basement);
        $newTotal = self::totalCovered($covered, $newFloors, $mumty, $basement);

        return new Areas(
            sqftPerMarla: $sqftPerMarla,
            marlaCount: $marlaCount,
            plotArea: $plotArea,
            marlaEff: $marlaEff,
            coveredPerFloor: $covered,
            floors: $floors,
            newFloors: $newFloors,
            mumty: $mumty,
            basement: $basement,
            superstructure: $superstructure,
            total: $total,
            newTotal: $newTotal,
            footprint: $covered,
        );
    }

    private static function sqftPerMarla(EstimateInput $input, Catalog $catalog): BigDecimal
    {
        if ($input->marlaMode === 'own') {
            return Dec::of($input->ownSqftPerMarla ?? throw new InvalidEstimateInput('marla_standard.sqft_per_marla', 'Square feet per marla is required.'));
        }

        return $catalog->standards[$input->standardId ?? 0]
            ?? throw new InvalidEstimateInput('marla_standard', 'Choose a marla standard.');
    }
}
