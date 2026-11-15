<?php

declare(strict_types=1);

namespace App\Estimator;

use Brick\Math\BigDecimal;
use Brick\Math\BigNumber;
use Brick\Math\RoundingMode;
use InvalidArgumentException;

/**
 * BigDecimal helpers. Every number entering App\Estimator passes through Dec::of(), so no native float
 * is ever used in arithmetic. Floats arriving from JSON are converted with their shortest exact
 * representation (1361.25 stays 1361.25).
 */
final class Dec
{
    /** Internal working scale for divisions (7.5: "BigDecimal at scale 4"). */
    public const SCALE = 4;

    public static function of(mixed $value): BigDecimal
    {
        if ($value instanceof BigNumber) {
            return $value->toBigDecimal();
        }
        if (is_int($value)) {
            return BigDecimal::of($value);
        }
        if (is_float($value)) {
            return BigDecimal::fromFloatShortest($value);
        }
        if (is_string($value) && trim($value) !== '') {
            return BigDecimal::of(trim($value));
        }
        if (is_bool($value)) {
            return BigDecimal::of($value ? 1 : 0);
        }

        throw new InvalidArgumentException('Not a number: '.var_export($value, true));
    }

    public static function ofNullable(mixed $value): ?BigDecimal
    {
        if ($value === null || $value === '') {
            return null;
        }

        return self::of($value);
    }

    public static function zero(): BigDecimal
    {
        return BigDecimal::zero();
    }

    public static function one(): BigDecimal
    {
        return BigDecimal::one();
    }

    /** a / b at the working scale, half up. */
    public static function div(BigDecimal $a, BigDecimal|int|string $b, int $scale = self::SCALE): BigDecimal
    {
        return $a->dividedBy($b, $scale, RoundingMode::HalfUp);
    }

    /** value × pct / 100, exact. */
    public static function pct(BigDecimal $value, BigDecimal $pct): BigDecimal
    {
        return $value->multipliedBy($pct)->dividedByExact(100);
    }

    /** Plain decimal string without trailing zeros ("2150", "1361.25"), for breakdowns. */
    public static function str(?BigDecimal $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $stripped = $value->strippedOfTrailingZeros();

        return $stripped->getScale() < 0 ? $stripped->toScale(0)->toString() : $stripped->toString();
    }

    /**
     * JSON number for API output only (serialization boundary): int when integral, otherwise the
     * shortest decimal. Never used in arithmetic.
     */
    public static function json(?BigDecimal $value): int|float|null
    {
        if ($value === null) {
            return null;
        }
        $stripped = $value->strippedOfTrailingZeros();
        if ($stripped->getScale() <= 0) {
            return $stripped->toScale(0)->toInt();
        }

        return $stripped->toFloat();
    }

    /** Whole-rupee integer, half up. */
    public static function toInt(BigDecimal $value): int
    {
        return $value->toScale(0, RoundingMode::HalfUp)->toInt();
    }
}
