<?php

declare(strict_types=1);

namespace App\Services\Estimator;

use App\Estimator\Data\RateVersionData;
use App\Estimator\Dec;
use App\Estimator\MaterialIndex;
use App\Estimator\RateResolver;
use App\Models\ConstructionStage;
use App\Models\Material;
use App\Models\RateVersion;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Throwable;

/**
 * Baseline preview for the "Material indexing" tab of a rate version (BACKEND-PLAN 7.5 step 7, 7.6).
 *
 * Shows, per material, the baseline (the version's snapshot, or for a draft the current prices the
 * snapshot would take at activation), today's price (all locations) and the change; and per stage the
 * weight sum and the index k_s the engine would apply today IF indexing were enabled. k_s is computed by
 * the engine's own MaterialIndex::factor(), so the preview and the estimator can never disagree.
 */
final class MaterialIndexPreview
{
    /**
     * @param  array<string, mixed>  $formWeights  the form state "weights": s{stageId} => m{materialId} => weight
     * @return array{baseline_source: string, enabled: bool, cap: string, materials: list<array<string, string|null>>, stages: list<array<string, mixed>>}
     */
    public static function build(?RateVersion $version, array $formWeights, mixed $cap, bool $enabled): array
    {
        $cap = self::decimalOr($cap, null) ?? Dec::of('0.25');
        $snapshot = $version === null ? [] : (array) $version->material_baseline;
        $source = $snapshot === [] ? 'current' : 'snapshot';
        if ($snapshot === []) {
            $snapshot = app(RateVersionService::class)->baselineSnapshot();
        }

        $today = RateResolver::today();
        $current = MaterialIndex::currentPrices($today, null);
        $materials = Material::query()->orderBy('sort')->orderBy('id')->get();

        $baseline = [];
        $materialRows = [];
        $keys = [];
        foreach ($materials as $material) {
            $id = (int) $material->getKey();
            $keys[$id] = (string) $material->key;
            $base = Dec::ofNullable($snapshot[(string) $id] ?? $snapshot[$id] ?? null);
            if ($base !== null) {
                $baseline[$id] = $base;
            }
            $now = $current[$id] ?? null;
            $materialRows[] = [
                'key' => (string) $material->key,
                'name' => (string) $material->getTranslation('name', 'en'),
                'baseline' => Dec::str($base),
                'current' => Dec::str($now),
                'change' => $base === null || $now === null || $base->isZero()
                    ? null
                    : self::signedPct($now->minus($base)->multipliedBy(100)->dividedBy($base, 1, RoundingMode::HalfUp)),
            ];
        }

        $weights = [];
        $stageRows = [];
        $stages = ConstructionStage::query()->where('is_active', true)->where('is_priced', true)->orderBy('sort')->get();
        foreach ($stages as $stage) {
            $row = (array) ($formWeights['s'.$stage->getKey()] ?? []);
            $sum = Dec::zero();
            foreach ($row as $materialKey => $value) {
                $weight = self::decimalOr($value, null);
                if ($weight === null || $weight->isZero()) {
                    continue;
                }
                $weights[(string) $stage->key][(int) substr((string) $materialKey, 1)] = $weight;
                $sum = $sum->plus($weight);
            }

            $stageRows[] = [
                'key' => (string) $stage->key,
                'name' => (string) $stage->getTranslation('name', 'en'),
                'sum' => Dec::str($sum),
                'over' => $sum->isGreaterThan(Dec::one()),
                'k' => null,
                'clamped' => false,
                'warnings' => [],
            ];
        }

        $data = self::versionData($cap, $baseline, $weights);
        foreach ($stageRows as $i => $row) {
            $factor = MaterialIndex::factor($data, (string) $row['key'], $current, $keys);
            $stageRows[$i]['k'] = isset($data->weights[$row['key']]) ? (string) $factor['k']->toScale(4, RoundingMode::HalfUp) : null;
            $stageRows[$i]['clamped'] = $factor['clamped'];
            $stageRows[$i]['warnings'] = $factor['warnings'];
        }

        return [
            'baseline_source' => $source,
            'enabled' => $enabled,
            'cap' => (string) Dec::str($cap),
            'materials' => $materialRows,
            'stages' => $stageRows,
        ];
    }

    /**
     * @param  array<int, BigDecimal>  $baseline
     * @param  array<string, array<int, BigDecimal>>  $weights
     */
    private static function versionData(BigDecimal $cap, array $baseline, array $weights): RateVersionData
    {
        return new RateVersionData(
            id: null,
            code: 'PREVIEW',
            isVerified: false,
            isPlaceholder: true,
            contingencyPct: Dec::zero(),
            taxEnabled: false,
            taxPct: Dec::zero(),
            taxLabel: null,
            roundingStep: 1,
            perSqftRounding: 1,
            minSpreadPct: Dec::zero(),
            storeyFactors: [],
            mumtyFactor: Dec::one(),
            indexingEnabled: true, // "what k would be if indexing were on"
            indexCap: $cap,
            materialBaseline: $baseline,
            rateLines: [],
            addonRates: [],
            weights: $weights,
        );
    }

    private static function decimalOr(mixed $value, ?string $default): ?BigDecimal
    {
        if ($value === null || $value === '' || ! is_numeric($value)) {
            return $default === null ? null : Dec::of($default);
        }

        try {
            return Dec::of(is_string($value) ? $value : (string) $value);
        } catch (Throwable) {
            return $default === null ? null : Dec::of($default);
        }
    }

    private static function signedPct(BigDecimal $pct): string
    {
        return ($pct->isPositive() ? '+' : '').$pct.' %';
    }
}
