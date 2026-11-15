<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

// Appendix D: how an add-on rate is applied (7.5 step 9).
enum AddonPricingType: string implements HasColor, HasLabel
{
    case LumpSum = 'lump_sum';
    case PerSqftInput = 'per_sqft_input';
    case PerSqftCovered = 'per_sqft_covered';
    case PerSqftPlot = 'per_sqft_plot';
    case PerMarla = 'per_marla';
    case PerUnit = 'per_unit';
    case PercentOfStages = 'percent_of_stages';

    public function getLabel(): string
    {
        return match ($this) {
            self::LumpSum => 'Lump sum',
            self::PerSqftInput => 'Per sq ft of its own area input',
            self::PerSqftCovered => 'Per sq ft of covered area being built',
            self::PerSqftPlot => 'Per sq ft of plot',
            self::PerMarla => 'Per marla',
            self::PerUnit => 'Per unit (quantity)',
            self::PercentOfStages => 'Percent of stage costs',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::LumpSum => 'primary',
            self::PerSqftInput => 'info',
            self::PerSqftCovered => 'info',
            self::PerSqftPlot => 'info',
            self::PerMarla => 'info',
            self::PerUnit => 'gray',
            self::PercentOfStages => 'warning',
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
