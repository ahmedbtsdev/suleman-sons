<?php

declare(strict_types=1);

namespace App\Estimator;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

/**
 * Step 12 rounding (BACKEND-PLAN 7.5): honest ranges. Rounding happens only here, at the end.
 */
final class Rounding
{
    /** floor(value / step) × step */
    public static function floorTo(BigDecimal $value, int $step): BigDecimal
    {
        $step = max(1, $step);

        return $value->dividedBy($step, 0, RoundingMode::Floor)->multipliedBy($step);
    }

    /** ceil(value / step) × step */
    public static function ceilTo(BigDecimal $value, int $step): BigDecimal
    {
        $step = max(1, $step);

        return $value->dividedBy($step, 0, RoundingMode::Ceiling)->multipliedBy($step);
    }

    /** round_half_up(value / step) × step */
    public static function halfUpTo(BigDecimal $value, int $step): BigDecimal
    {
        $step = max(1, $step);

        return $value->dividedBy($step, 0, RoundingMode::HalfUp)->multipliedBy($step);
    }

    /** Display rounding of stage / add-on lines (nearest 1,000). Totals never use this. */
    public static function displayLine(BigDecimal $value): int
    {
        return self::halfUpTo($value, 1000)->toInt();
    }

    /**
     * Total range: floor the min, ceil the max, then widen to the minimum spread if needed.
     *
     * @return array{min: BigDecimal, max: BigDecimal, widened: bool}
     */
    public static function totalRange(BigDecimal $min, BigDecimal $max, int $step, BigDecimal $minSpreadPct): array
    {
        $roundedMin = self::floorTo($min, $step);
        $roundedMax = self::ceilTo($max, $step);
        $widened = false;

        $requiredSpread = Dec::pct($roundedMin, $minSpreadPct);
        if ($roundedMax->minus($roundedMin)->isLessThan($requiredSpread)) {
            $target = $roundedMin->plus($requiredSpread); // total_min × (1 + pct/100)
            $roundedMax = self::ceilTo($target, $step);
            $widened = true;
        }

        return ['min' => $roundedMin, 'max' => $roundedMax, 'widened' => $widened];
    }

    /** per_sqft = round_half_up(total / area, to nearest step) */
    public static function perSqft(BigDecimal $total, BigDecimal $area, int $step): int
    {
        if ($area->isZero()) {
            return 0;
        }

        $step = max(1, $step);

        // Single rounding: total / (area × step), half up, × step.
        return $total->dividedBy($area->multipliedBy($step), 0, RoundingMode::HalfUp)->multipliedBy($step)->toInt();
    }
}
