<?php

declare(strict_types=1);

namespace App\Estimator\Data;

use Brick\Math\BigDecimal;

/**
 * Immutable snapshot of the estimator configuration needed for one calculation (7.2). The engine is
 * pure: it reads only this snapshot, so golden examples run without a database.
 * Built from the database by App\Estimator\CatalogLoader, or by hand in unit tests.
 */
final class Catalog
{
    /**
     * @param  array<string, PackageData>  $packages  by key
     * @param  array<string, StageData>  $stages  by key
     * @param  array<string, TierData>  $tiers  by key
     * @param  array<string, AddonData>  $addons  by key (active add-ons only)
     * @param  array<int, LocationData>  $locations  by id (active)
     * @param  array<int, BigDecimal>  $presets  plot preset id => marla count
     * @param  array<int, BigDecimal>  $standards  marla standard id => sq ft per marla
     * @param  array<int, BigDecimal>  $materialPrices  material id => current price (for the date and location)
     * @param  array<int, string>  $materialKeys  material id => key
     */
    public function __construct(
        public readonly array $packages,
        public readonly array $stages,
        public readonly array $tiers,
        public readonly array $addons,
        public readonly array $locations,
        public readonly array $presets,
        public readonly array $standards,
        public readonly ?RateVersionData $version,
        public readonly array $materialPrices = [],
        public readonly array $materialKeys = [],
    ) {}

    /** Stages sorted by sort order. @return list<StageData> */
    public function orderedStages(): array
    {
        $stages = array_values($this->stages);
        usort($stages, fn (StageData $a, StageData $b): int => [$a->sort, $a->key] <=> [$b->sort, $b->key]);

        return $stages;
    }

    public function defaultLocation(): ?LocationData
    {
        $locations = array_values($this->locations);
        usort($locations, fn (LocationData $a, LocationData $b): int => [$a->sort, $a->id] <=> [$b->sort, $b->id]);

        return $locations[0] ?? null;
    }

    public function withVersion(?RateVersionData $version): self
    {
        return new self($this->packages, $this->stages, $this->tiers, $this->addons, $this->locations,
            $this->presets, $this->standards, $version, $this->materialPrices, $this->materialKeys);
    }

    /**
     * @param  array<int, BigDecimal>  $prices
     */
    public function withMaterialPrices(array $prices): self
    {
        return new self($this->packages, $this->stages, $this->tiers, $this->addons, $this->locations,
            $this->presets, $this->standards, $this->version, $prices, $this->materialKeys);
    }
}
