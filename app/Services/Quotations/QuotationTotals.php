<?php

declare(strict_types=1);

namespace App\Services\Quotations;

use App\Models\Quotation;
use App\Models\QuotationItem;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

/**
 * 7.10 quotation arithmetic, exact decimals (brick/math, like the estimator): amount = qty × rate (half up
 * to whole rupees); subtotal = Σ amounts; tax = (subtotal − discount) × tax_pct / 100 (half up);
 * total = subtotal − discount + tax. A discount larger than the subtotal is capped at the subtotal.
 */
final class QuotationTotals
{
    public static function amount(mixed $qty, mixed $rate): int
    {
        return self::dec($qty)->multipliedBy(self::dec($rate))->toScale(0, RoundingMode::HalfUp)->toInt();
    }

    /** @return array{subtotal_pkr: int, discount_pkr: int, tax_pkr: int, total_pkr: int} */
    public static function compute(int $subtotal, int $discount, mixed $taxPct): array
    {
        $discount = max(0, min($discount, $subtotal));
        $taxable = $subtotal - $discount;
        $tax = BigDecimal::of($taxable)->multipliedBy(self::dec($taxPct))->dividedBy(100, 0, RoundingMode::HalfUp)->toInt();

        return ['subtotal_pkr' => $subtotal, 'discount_pkr' => $discount, 'tax_pkr' => max(0, $tax), 'total_pkr' => $taxable + max(0, $tax)];
    }

    /** Recomputes every line amount and the quotation totals, and saves. */
    public static function recalculate(Quotation $quotation): Quotation
    {
        $subtotal = 0;
        foreach ($quotation->items()->get() as $item) {
            /** @var QuotationItem $item */
            $amount = self::amount($item->qty, $item->rate);
            if ($item->amount_pkr !== $amount) {
                $item->forceFill(['amount_pkr' => $amount])->saveQuietly();
            }
            $subtotal += $amount;
        }

        $quotation->forceFill(self::compute($subtotal, (int) $quotation->discount_pkr, $quotation->tax_pct))->save();

        return $quotation;
    }

    private static function dec(mixed $value): BigDecimal
    {
        $string = trim((string) ($value ?? '0'));

        return BigDecimal::of(is_numeric($string) ? $string : '0');
    }
}
