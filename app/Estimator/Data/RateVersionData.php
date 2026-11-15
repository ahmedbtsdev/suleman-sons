<?php

declare(strict_types=1);

namespace App\Estimator\Data;

use App\Estimator\Dec;
use Brick\Math\BigDecimal;

final class RateVersionData
{
    /** Tier key used for add-on rates that apply to all tiers (quality_tier_id NULL). */
    public const ALL_TIERS = '*';

    /**
     * @param  array<int, BigDecimal>  $storeyFactors  floors => factor
     * @param  array<int, BigDecimal>  $materialBaseline  material id => baseline price
     * @param  array<string, array<string, RateLineData>>  $rateLines  stage key => tier key => line
     * @param  array<string, array<string, AddonRateData>>  $addonRates  addon key => tier key|'*' => rate
     * @param  array<string, array<int, BigDecimal>>  $weights  stage key => material id => weight
     */
    public function __construct(
        public readonly ?int $id,
        public readonly string $code,
        public readonly bool $isVerified,
        public readonly bool $isPlaceholder,
        public readonly BigDecimal $contingencyPct,
        public readonly bool $taxEnabled,
        public readonly BigDecimal $taxPct,
        public readonly ?string $taxLabel,
        public readonly int $roundingStep,
        public readonly int $perSqftRounding,
        public readonly BigDecimal $minSpreadPct,
        public readonly array $storeyFactors,
        public readonly BigDecimal $mumtyFactor,
        public readonly bool $indexingEnabled,
        public readonly BigDecimal $indexCap,
        public readonly array $materialBaseline,
        public readonly array $rateLines,
        public readonly array $addonRates,
        public readonly array $weights,
        public readonly string $currency = 'PKR',
        public readonly string $status = 'active',
    ) {}

    public function rateLine(string $stageKey, string $tierKey): ?RateLineData
    {
        return $this->rateLines[$stageKey][$tierKey] ?? null;
    }

    /** Tier-specific add-on rate, falling back to the all-tiers rate (7.5 step 9). */
    public function addonRate(string $addonKey, string $tierKey): ?AddonRateData
    {
        return $this->addonRates[$addonKey][$tierKey] ?? $this->addonRates[$addonKey][self::ALL_TIERS] ?? null;
    }

    /**
     * Storey factor f_F (7.5 step 6): exact key, otherwise the value of the highest defined key not
     * above F (so F=4 with keys 1-3 uses key 3); 1.0 when nothing is defined.
     */
    public function storeyFactor(int $floors): BigDecimal
    {
        if (isset($this->storeyFactors[$floors])) {
            return $this->storeyFactors[$floors];
        }

        $keys = array_keys($this->storeyFactors);
        sort($keys);
        $chosen = null;
        foreach ($keys as $key) {
            if ($key <= $floors) {
                $chosen = $key;
            }
        }
        if ($chosen === null && $keys !== []) {
            $chosen = $keys[0];
        }

        return $chosen === null ? Dec::one() : $this->storeyFactors[$chosen];
    }
}
