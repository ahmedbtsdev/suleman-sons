<?php

declare(strict_types=1);

namespace App\Estimator\Data;

use App\Enums\PriceMode;
use App\Enums\StageDisplay;
use Brick\Math\BigDecimal;

final class PackageData
{
    /**
     * @param  list<string>  $stageKeys  stages priced by this package (package_stage)
     */
    public function __construct(
        public readonly int $id,
        public readonly string $key,
        public readonly string $name,
        public readonly PriceMode $priceMode,
        public readonly BigDecimal $rateMultiplier,
        public readonly bool $excludesFoundation,
        public readonly StageDisplay $finishingDisplay,
        public readonly StageDisplay $greyDisplay,
        public readonly array $stageKeys,
        public readonly string $enquiryType = '',
        public readonly ?string $constructionTypeLabel = null,
    ) {}

    public function includesStage(string $stageKey): bool
    {
        return in_array($stageKey, $this->stageKeys, true);
    }

    public function includesFinishing(): bool
    {
        return $this->finishingDisplay === StageDisplay::Included;
    }
}
