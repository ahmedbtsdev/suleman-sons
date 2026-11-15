<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

// Estimator step an add-on belongs to (7.2 addons.step). Not in Appendix D; added by track B.
enum AddonStep: string implements HasColor, HasLabel
{
    case BuildingDetails = 'building_details';
    case AdditionalRequirements = 'additional_requirements';

    public function getLabel(): string
    {
        return match ($this) {
            self::BuildingDetails => 'Step 3: Building details',
            self::AdditionalRequirements => 'Step 5: Additional requirements',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::BuildingDetails => 'gray',
            self::AdditionalRequirements => 'gray',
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
