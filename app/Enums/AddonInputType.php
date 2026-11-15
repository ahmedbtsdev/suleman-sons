<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

// Appendix D: how an add-on is entered in the estimator.
enum AddonInputType: string implements HasColor, HasLabel
{
    case Toggle = 'toggle';
    case ToggleArea = 'toggle_area';
    case ToggleQty = 'toggle_qty';
    case MultiSelectItem = 'multi_select_item';

    public function getLabel(): string
    {
        return match ($this) {
            self::Toggle => 'Toggle',
            self::ToggleArea => 'Toggle + area',
            self::ToggleQty => 'Toggle + quantity',
            self::MultiSelectItem => 'Extra (multi-select tile)',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Toggle => 'gray',
            self::ToggleArea => 'gray',
            self::ToggleQty => 'gray',
            self::MultiSelectItem => 'gray',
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
