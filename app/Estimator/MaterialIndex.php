<?php

declare(strict_types=1);

namespace App\Estimator;

use App\Estimator\Data\RateVersionData;
use App\Models\Material;
use App\Models\MaterialPrice;
use Brick\Math\BigDecimal;
use Carbon\CarbonInterface;

/**
 * Step 7 (BACKEND-PLAN 7.5): the material index k_s of a stage.
 *
 *   k_s = 1 + Σ_i w_{s,i} × (P_now_i / P_base_i − 1), clamped to [1 − cap, 1 + cap]
 *
 * k_s is 1.0 when indexing is disabled or the stage has no weights. A material without a current
 * price or a baseline is left out (its term is 0) and reported as a warning.
 */
final class MaterialIndex
{
    /**
     * @param  array<int, BigDecimal>  $currentPrices  material id => P_now
     * @param  array<int, string>  $materialKeys  material id => key (for the breakdown)
     * @return array{k: BigDecimal, terms: list<array<string, string|null>>, clamped: bool, warnings: list<string>}
     */
    public static function factor(RateVersionData $version, string $stageKey, array $currentPrices, array $materialKeys = []): array
    {
        $one = Dec::one();
        $weights = $version->weights[$stageKey] ?? [];

        if (! $version->indexingEnabled || $weights === []) {
            return ['k' => $one, 'terms' => [], 'clamped' => false, 'warnings' => []];
        }

        $k = $one;
        $terms = [];
        $warnings = [];
        foreach ($weights as $materialId => $weight) {
            $key = $materialKeys[$materialId] ?? (string) $materialId;
            $now = $currentPrices[$materialId] ?? null;
            $base = $version->materialBaseline[$materialId] ?? null;
            if ($now === null || $base === null || $base->isZero()) {
                $warnings[] = 'material_index_skipped:'.$key;
                $terms[] = ['material' => $key, 'weight' => Dec::str($weight), 'p_now' => Dec::str($now), 'p_base' => Dec::str($base), 'term' => null];

                continue;
            }
            // w × (P_now / P_base − 1) = w × (P_now − P_base) / P_base
            $term = Dec::div($weight->multipliedBy($now->minus($base)), $base, 8);
            $k = $k->plus($term);
            $terms[] = ['material' => $key, 'weight' => Dec::str($weight), 'p_now' => Dec::str($now), 'p_base' => Dec::str($base), 'term' => Dec::str($term)];
        }

        $low = $one->minus($version->indexCap);
        $high = $one->plus($version->indexCap);
        $clamped = $k->isLessThan($low) || $k->isGreaterThan($high);
        $k = $k->clamp($low, $high);

        return ['k' => $k, 'terms' => $terms, 'clamped' => $clamped, 'warnings' => $warnings];
    }

    /**
     * Current price per material for a date and location (7.5 step 7):
     * latest price with effective_on <= date, location-specific rows preferred over all-location rows.
     *
     * @return array<int, BigDecimal> material id => price
     */
    public static function currentPrices(CarbonInterface $date, ?int $locationId): array
    {
        $prices = [];
        foreach (Material::query()->pluck('id') as $materialId) {
            $price = self::currentPrice((int) $materialId, $date, $locationId);
            if ($price !== null) {
                $prices[(int) $materialId] = $price;
            }
        }

        return $prices;
    }

    public static function currentPrice(int $materialId, CarbonInterface $date, ?int $locationId): ?BigDecimal
    {
        $row = MaterialPrice::query()
            ->where('material_id', $materialId)
            ->whereDate('effective_on', '<=', $date->toDateString())
            ->where(function ($query) use ($locationId): void {
                $query->whereNull('estimate_location_id');
                if ($locationId !== null) {
                    $query->orWhere('estimate_location_id', $locationId);
                }
            })
            ->orderByRaw('CASE WHEN estimate_location_id IS NULL THEN 1 ELSE 0 END')
            ->orderByDesc('effective_on')
            ->orderByDesc('id')
            ->first();

        return $row === null ? null : Dec::of($row->getRawOriginal('price'));
    }
}
