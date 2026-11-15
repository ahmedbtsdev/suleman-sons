<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

// Appendix D: unit of a stage rate line (7.5 step 5).
enum RateUnit: string implements HasColor, HasLabel
{
    case SqftCovered = 'sqft_covered';
    case SqftFootprint = 'sqft_footprint';
    case MarlaPlot = 'marla_plot';

    public function getLabel(): string
    {
        return match ($this) {
            self::SqftCovered => 'Per sq ft covered',
            self::SqftFootprint => 'Per sq ft footprint',
            self::MarlaPlot => 'Per marla of plot',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::SqftCovered => 'primary',
            self::SqftFootprint => 'info',
            self::MarlaPlot => 'gray',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->getLabel();
        }

        return $options;
    }
}
