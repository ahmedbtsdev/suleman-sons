<?php

declare(strict_types=1);

namespace App\Estimator\Data;

use Brick\Math\BigDecimal;

final class LocationData
{
    /**
     * @param  BigDecimal|null  $multiplier  null = on request (7.5 step 4)
     */
    public function __construct(
        public readonly int $id,
        public readonly string $label,
        public readonly ?BigDecimal $multiplier,
        public readonly ?int $travelMinPkr = null,
        public readonly ?int $travelMaxPkr = null,
        public readonly int $sort = 0,
    ) {}
}
