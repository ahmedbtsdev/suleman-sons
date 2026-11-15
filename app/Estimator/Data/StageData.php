<?php

declare(strict_types=1);

namespace App\Estimator\Data;

use App\Enums\RateUnit;

final class StageData
{
    public function __construct(
        public readonly int $id,
        public readonly string $key,
        public readonly string $name,
        public readonly int $sort,
        public readonly bool $isPriced = true,
        public readonly bool $appliesStoreyFactor = true,
        public readonly RateUnit $defaultUnit = RateUnit::SqftCovered,
    ) {}
}
