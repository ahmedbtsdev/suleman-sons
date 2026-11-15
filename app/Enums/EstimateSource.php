<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

// Appendix D: where an estimate row came from.
enum EstimateSource: string implements HasColor, HasLabel
{
    case Public = 'public';
    case AdminTest = 'admin_test';
    case Staff = 'staff';

    public function getLabel(): string
    {
        return match ($this) {
            self::Public => 'Public site',
            self::AdminTest => 'Admin test',
            self::Staff => 'Staff',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Public => 'success',
            self::AdminTest => 'gray',
            self::Staff => 'info',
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
