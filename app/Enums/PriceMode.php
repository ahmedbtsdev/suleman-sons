<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

// Appendix D: how a package or tier is priced.
enum PriceMode: string implements HasColor, HasLabel
{
    case Auto = 'auto';
    case OnSite = 'on_site';

    public function getLabel(): string
    {
        return match ($this) {
            self::Auto => 'Auto-priced',
            self::OnSite => 'Assessed on site',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Auto => 'success',
            self::OnSite => 'warning',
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
