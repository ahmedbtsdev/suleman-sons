<?php

declare(strict_types=1);

namespace App\Services\Estimates;

use App\Estimator\MoneyFormatter;
use App\Models\Estimate;
use App\Settings\EstimatorSettings;
use Illuminate\Database\Eloquent\Model;
use Throwable;

/**
 * Customer-facing estimate text (PDF + estimate_customer mail). Rule 0.1.4 / 7.9: money is shown only when
 * the estimate was priced and shown, its rate version is client-verified AND "Show prices" is on now.
 * Otherwise the customer gets the area figures and scope only, never a price.
 */
final class EstimatePresenter
{
    public const NO_PRICE_LINE = 'Our team will prepare your cost estimate personally.';

    public static function showsPrices(Estimate $estimate): bool
    {
        if (! $estimate->priced || ! $estimate->prices_visible
            || $estimate->internal_total_min_pkr === null || $estimate->internal_total_max_pkr === null) {
            return false;
        }

        $estimate->loadMissing('rateVersion');
        if ($estimate->rateVersion?->is_verified !== true) {
            return false;
        }

        try {
            return app(EstimatorSettings::class)->show_prices;
        } catch (Throwable) {
            return false;
        }
    }

    /** "PKR 57,50,000 – 69,00,000" (null when prices may not be shown). */
    public static function customerRange(Estimate $estimate): ?string
    {
        if (! self::showsPrices($estimate)) {
            return null;
        }

        return self::formatter()->formatRange((int) $estimate->internal_total_min_pkr, (int) $estimate->internal_total_max_pkr);
    }

    /** Areas only: "Grey Structure, 5 marla plot (1,125 sq ft), 2 floor(s), 2,150 sq ft covered." */
    public static function customerSummary(Estimate $estimate): string
    {
        $estimate->loadMissing('package');
        $parts = [self::name($estimate->package) ?? 'Estimate'];

        $plot = self::sqft($estimate->plot_area_sqft).' sq ft';
        if ($estimate->marla_count !== null && (float) $estimate->marla_count > 0) {
            $plot = self::number($estimate->marla_count).' marla plot ('.$plot.')';
        } else {
            $plot = 'plot of '.$plot;
        }
        $parts[] = $plot;
        $parts[] = $estimate->floors.' floor(s)';
        $parts[] = self::sqft($estimate->total_covered_sqft).' sq ft covered';

        return implode(', ', $parts).'.';
    }

    /** Translated name of a catalog model (spatie translatable) or null. */
    public static function name(?Model $model, string $attribute = 'name'): ?string
    {
        if ($model === null) {
            return null;
        }

        if (method_exists($model, 'getTranslation')) {
            $value = $model->getTranslation($attribute, app()->getLocale(), true);

            return is_string($value) && $value !== '' ? $value : null;
        }

        $value = $model->getAttribute($attribute);

        return is_string($value) ? $value : null;
    }

    public static function sqft(mixed $value): string
    {
        return $value === null ? '0' : self::number($value);
    }

    /** 1125.00 → "1,125"; 1361.25 → "1,361.25". */
    public static function number(mixed $value): string
    {
        $string = (string) $value;
        $decimals = str_contains($string, '.') ? strlen(rtrim(substr($string, strpos($string, '.') + 1), '0')) : 0;

        return number_format((float) $string, min($decimals, 2));
    }

    public static function formatter(): MoneyFormatter
    {
        try {
            $mode = (string) app(EstimatorSettings::class)->money_format;
        } catch (Throwable) {
            $mode = 'lakh';
        }

        return new MoneyFormatter($mode !== '' ? $mode : 'lakh');
    }

    /** Status label of a scope row (7.10 "included / arranged separately"). */
    public static function scopeLabel(string $status): string
    {
        return match ($status) {
            'included' => 'Included',
            'assessed_on_site' => 'Assessed on site',
            'not_included' => 'Not included',
            'separate', 'arranged_separately' => 'Arranged separately',
            default => ucfirst(str_replace('_', ' ', $status)),
        };
    }

    /** Status label of an add-on line. */
    public static function addonLabel(string $status): string
    {
        return match ($status) {
            'priced' => 'Included in the estimate',
            'included_in_package' => 'Included in the package',
            'assessed_on_site' => 'Assessed on site',
            'not_in_package' => 'Not part of this package',
            'deduplicated' => 'Covered by another item',
            default => ucfirst(str_replace('_', ' ', $status)),
        };
    }
}
