<?php

declare(strict_types=1);

namespace App\Estimator\Data;

use App\Enums\PriceMode;

final class TierData
{
    public function __construct(
        public readonly int $id,
        public readonly string $key,
        public readonly string $name,
        public readonly PriceMode $priceMode = PriceMode::Auto,
    ) {}
}
