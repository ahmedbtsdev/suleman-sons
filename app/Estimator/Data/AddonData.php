<?php

declare(strict_types=1);

namespace App\Estimator\Data;

use App\Enums\AddonInputType;

final class AddonData
{
    /**
     * @param  list<string>  $supersedes  add-on keys dropped from pricing when this one is selected
     */
    public function __construct(
        public readonly int $id,
        public readonly string $key,
        public readonly string $name,
        public readonly AddonInputType $inputType,
        public readonly bool $requiresFinishing = false,
        public readonly array $supersedes = [],
        public readonly ?string $mapsToExtra = null,
        public readonly int $sort = 0,
    ) {}
}
