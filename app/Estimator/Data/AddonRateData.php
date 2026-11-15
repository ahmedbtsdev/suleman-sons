<?php

declare(strict_types=1);

namespace App\Estimator\Data;

use App\Enums\AddonPricingType;
use Brick\Math\BigDecimal;

final class AddonRateData
{
    /**
     * @param  list<string>  $includedInPackages  package keys where this add-on is part of the package (cost 0)
     */
    public function __construct(
        public readonly AddonPricingType $pricingType,
        public readonly ?BigDecimal $min,
        public readonly ?BigDecimal $max,
        public readonly bool $appliesLocation = true,
        public readonly array $includedInPackages = [],
    ) {}
}
