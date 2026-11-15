<?php

declare(strict_types=1);

namespace App\Estimator;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

/**
 * PKR display formatting (BACKEND-PLAN 7.5): "PKR 57,50,000" (South Asian grouping) and
 * "≈ PKR 57.5 lakh" (1 lakh = 100,000; 1 crore = 10,000,000). Mode "international" uses
 * 3-digit grouping and million / thousand. Pure string arithmetic, no floats.
 */
final class MoneyFormatter
{
    public const LAKH = 100_000;

    public const CRORE = 10_000_000;

    public function __construct(private readonly string $mode = 'lakh') {}

    /** "PKR 57,50,000" */
    public function format(BigDecimal|int|string $amount): string
    {
        return 'PKR '.$this->group($amount);
    }

    /** "PKR 57,50,000 – 69,00,000" */
    public function formatRange(BigDecimal|int|string $min, BigDecimal|int|string $max): string
    {
        return 'PKR '.$this->group($min).' – '.$this->group($max);
    }

    /** "≈ PKR 57.5 lakh" */
    public function short(BigDecimal|int|string $amount): string
    {
        [$number, $unit] = $this->shortParts(Dec::of($amount));

        return '≈ PKR '.$number.($unit !== '' ? ' '.$unit : '');
    }

    /** "≈ PKR 57.5 – 69 lakh", or "≈ PKR 95 lakh – 1.05 crore" when the units differ. */
    public function shortRange(BigDecimal|int|string $min, BigDecimal|int|string $max): string
    {
        [$minNumber, $minUnit] = $this->shortParts(Dec::of($min));
        [$maxNumber, $maxUnit] = $this->shortParts(Dec::of($max));

        if ($minUnit === $maxUnit) {
            return '≈ PKR '.$minNumber.' – '.$maxNumber.($maxUnit !== '' ? ' '.$maxUnit : '');
        }

        return '≈ PKR '.$minNumber.($minUnit !== '' ? ' '.$minUnit : '').' – '.$maxNumber.($maxUnit !== '' ? ' '.$maxUnit : '');
    }

    /** Digit grouping of a whole-rupee amount (half up). */
    public function group(BigDecimal|int|string $amount): string
    {
        $value = Dec::of($amount)->toScale(0, RoundingMode::HalfUp);
        $negative = $value->isNegative();
        $digits = $value->abs()->toString();

        if ($this->mode === 'international') {
            $grouped = $this->groupBy($digits, 3, 3);
        } else {
            $grouped = $this->groupBy($digits, 3, 2);
        }

        return ($negative ? '-' : '').$grouped;
    }

    private function groupBy(string $digits, int $first, int $rest): string
    {
        if (strlen($digits) <= $first) {
            return $digits;
        }

        $tail = substr($digits, -$first);
        $head = substr($digits, 0, -$first);
        $groups = [];
        while (strlen($head) > $rest) {
            array_unshift($groups, substr($head, -$rest));
            $head = substr($head, 0, -$rest);
        }
        array_unshift($groups, $head);

        return implode(',', $groups).','.$tail;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function shortParts(BigDecimal $value): array
    {
        $abs = $value->abs();

        if ($this->mode === 'international') {
            if ($abs->isGreaterThanOrEqualTo(1_000_000)) {
                return [$this->compact($value, 1_000_000), 'million'];
            }

            return [$this->group($value), ''];
        }

        if ($abs->isGreaterThanOrEqualTo(self::CRORE)) {
            return [$this->compact($value, self::CRORE), 'crore'];
        }
        if ($abs->isGreaterThanOrEqualTo(self::LAKH)) {
            return [$this->compact($value, self::LAKH), 'lakh'];
        }

        return [$this->group($value), ''];
    }

    /** value / unit to at most 2 decimals, half up, trailing zeros removed: 57.50 → "57.5". */
    private function compact(BigDecimal $value, int $unit): string
    {
        $scaled = $value->dividedBy($unit, 2, RoundingMode::HalfUp)->strippedOfTrailingZeros();

        return $scaled->getScale() <= 0 ? $scaled->toScale(0)->toString() : $scaled->toString();
    }
}
