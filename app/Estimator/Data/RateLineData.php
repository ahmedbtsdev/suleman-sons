<?php

declare(strict_types=1);

namespace App\Estimator\Data;

use App\Enums\RateUnit;
use Brick\Math\BigDecimal;

final class RateLineData
{
    public function __construct(
        public readonly RateUnit $unit,
        public readonly ?BigDecimal $min,
        public readonly ?BigDecimal $max,
    ) {}

    public function isUsable(): bool
    {
        return $this->min !== null && $this->max !== null;
    }
}
