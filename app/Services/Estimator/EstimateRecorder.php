<?php

declare(strict_types=1);

namespace App\Services\Estimator;

use App\Enums\EstimateSource;
use App\Estimator\Dec;
use App\Estimator\EstimateInput;
use App\Estimator\EstimateResult;
use App\Estimator\EstimatorEngine;
use App\Estimator\Rounding;
use App\Models\Estimate;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Stores a calculation on the estimates table (BACKEND-PLAN 7.10, 14.4). One row per estimate token:
 * a second call with the same token updates the row. The internal_* columns always hold the computed
 * range, even when prices are hidden from the customer. Used by the admin test calculator
 * (source=admin_test) and reusable by the M7 calculate endpoint / SaveEstimate action.
 */
final class EstimateRecorder
{
    /**
     * @param  array<string, mixed>  $extra  ip_hash, user_agent, utm, created_by, lead_id
     */
    public function save(EstimateInput $input, EstimateResult $result, EstimateSource $source, bool $pricesVisible, ?string $token = null, array $extra = []): Estimate
    {
        return DB::transaction(function () use ($input, $result, $source, $pricesVisible, $token, $extra): Estimate {
            $estimate = $token !== null ? Estimate::query()->where('token', $token)->lockForUpdate()->first() : null;
            $estimate ??= new Estimate([
                'token' => (string) Str::uuid(),
                'reference' => 'TMP-'.Str::random(20),
                'source' => $source->value,
            ]);

            $areas = $result->areaValues;
            $estimate->fill(array_merge([
                'rate_version_id' => $result->rateVersionId,
                'project_package_id' => $result->packageId,
                'quality_tier_id' => $result->tierId,
                'estimate_location_id' => $result->locationId,
                'plot_mode' => $input->plotMode,
                'marla_count' => self::dec2($areas->marlaCount ?? $areas->marlaEff),
                'sqft_per_marla' => self::dec2($areas->sqftPerMarla),
                'length_ft' => $input->lengthFt,
                'width_ft' => $input->widthFt,
                'plot_area_sqft' => self::dec2($areas->plotArea),
                'floors' => $areas->floors,
                'existing_floors' => $input->existingFloors,
                'covered_per_floor_sqft' => self::dec2($areas->coveredPerFloor),
                'mumty_sqft' => self::dec2($areas->mumty),
                'basement_sqft' => self::dec2($areas->basement),
                'total_covered_sqft' => self::dec2($areas->total),
                'new_covered_sqft' => self::dec2($areas->newTotal),
                'footprint_sqft' => self::dec2($areas->footprint),
                'rooms' => $input->rooms,
                'roof_type' => $input->roofType,
                'addons' => self::addonLines($result),
                'other_requirement' => $input->otherRequirement !== null ? Str::limit($input->otherRequirement, 255, '') : null,
                'quality_note' => $input->qualityNote !== null ? Str::limit($input->qualityNote, 500, '') : null,
                'priced' => $result->priced,
                'partial' => $result->partial,
                'unpriced_reason' => $result->unpricedReason,
                'prices_visible' => $pricesVisible,
                'internal_total_min_pkr' => $result->totalMin,
                'internal_total_max_pkr' => $result->totalMax,
                'internal_per_sqft_min' => $result->perSqftMin,
                'internal_per_sqft_max' => $result->perSqftMax,
                'breakdown' => $result->breakdown + ['money' => $result->money, 'warnings' => $result->warnings, 'scope' => $result->scope],
                'input' => $input->toArray(),
                'engine_version' => EstimatorEngine::version(),
            ], array_intersect_key($extra, array_flip(['ip_hash', 'user_agent', 'utm', 'created_by', 'lead_id']))));
            $estimate->save();

            if (str_starts_with((string) $estimate->reference, 'TMP-')) {
                $estimate->forceFill(['reference' => self::reference($estimate)])->save();
            }

            return $estimate;
        });
    }

    /** SS-E-2026-000123 */
    public static function reference(Estimate $estimate): string
    {
        $prefix = (string) config('ss.estimates.reference_prefix', 'SS-E');

        return sprintf('%s-%s-%06d', $prefix, ($estimate->created_at ?? now())->format('Y'), $estimate->id);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function addonLines(EstimateResult $result): array
    {
        return array_map(fn (array $line): array => [
            'key' => $line['key'],
            'name' => $line['name'],
            'status' => $line['status'],
            'min' => $line['min'] instanceof BigDecimal ? Rounding::displayLine($line['min']) : null,
            'max' => $line['max'] instanceof BigDecimal ? Rounding::displayLine($line['max']) : null,
            'label' => $line['label'],
        ], $result->addons);
    }

    private static function dec2(?BigDecimal $value): ?string
    {
        return $value === null ? null : (string) Dec::str($value->toScale(2, RoundingMode::HalfUp));
    }
}
