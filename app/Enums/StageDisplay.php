<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

// How a package shows the grey/finishing stage (7.2 finishing_display / grey_display). Not in Appendix D; added by track B.
enum StageDisplay: string implements HasColor, HasLabel
{
    case Included = 'included';
    case ArrangedSeparately = 'arranged_separately';
    case AssessedOnSite = 'assessed_on_site';

    public function getLabel(): string
    {
        return match ($this) {
            self::Included => 'Included',
            self::ArrangedSeparately => 'Arranged separately',
            self::AssessedOnSite => 'Assessed on site',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Included => 'success',
            self::ArrangedSeparately => 'gray',
            self::AssessedOnSite => 'warning',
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
