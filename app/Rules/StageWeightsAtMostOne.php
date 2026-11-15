<?php

declare(strict_types=1);

namespace App\Rules;

use App\Filament\Clusters\Estimator\Support\RateMatrix;
use Brick\Math\BigDecimal;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * 7.6: the material weights of one stage add up to 1 or less. Implicit, so it runs even when the field
 * it is attached to (the stage's first weight cell) is empty.
 */
final class StageWeightsAtMostOne implements ValidationRule
{
    public bool $implicit = true;

    /** @param array<array-key, mixed> $row m{materialId} => weight */
    public function __construct(private readonly array $row, private readonly string $stageName) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $sum = RateMatrix::weightSum($this->row);
        if ($sum->isGreaterThan(BigDecimal::one())) {
            $fail("The material weights for {$this->stageName} add up to {$sum}; they must be 1 or less.");
        }
    }
}
