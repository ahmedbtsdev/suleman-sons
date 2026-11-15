<?php

declare(strict_types=1);

namespace App\Estimator;

use Brick\Math\BigDecimal;

/**
 * Resolved areas of 7.5 steps 1-2 (symbols in brackets).
 */
final class Areas
{
    public function __construct(
        public readonly BigDecimal $sqftPerMarla,     // S_m
        public readonly ?BigDecimal $marlaCount,      // M (null in dimensions mode)
        public readonly BigDecimal $plotArea,         // A
        public readonly BigDecimal $marlaEff,         // M_eff = A / S_m
        public readonly BigDecimal $coveredPerFloor,  // C
        public readonly int $floors,                  // F
        public readonly int $newFloors,               // F_new
        public readonly BigDecimal $mumty,            // Mu
        public readonly BigDecimal $basement,         // B
        public readonly BigDecimal $superstructure,   // SUP
        public readonly BigDecimal $total,            // T
        public readonly BigDecimal $newTotal,         // T_new
        public readonly BigDecimal $footprint,        // G
    ) {}

    /**
     * @return array<string, string|int|null>
     */
    public function toBreakdown(): array
    {
        return [
            'S_m' => Dec::str($this->sqftPerMarla),
            'M' => Dec::str($this->marlaCount),
            'A' => Dec::str($this->plotArea),
            'M_eff' => Dec::str($this->marlaEff),
            'C' => Dec::str($this->coveredPerFloor),
            'F' => $this->floors,
            'F_new' => $this->newFloors,
            'Mu' => Dec::str($this->mumty),
            'B' => Dec::str($this->basement),
            'SUP' => Dec::str($this->superstructure),
            'T' => Dec::str($this->total),
            'T_new' => Dec::str($this->newTotal),
            'G' => Dec::str($this->footprint),
        ];
    }
}
