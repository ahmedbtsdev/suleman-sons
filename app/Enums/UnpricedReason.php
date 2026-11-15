<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

// Appendix D: why an estimate is not priced (7.5 steps 3-5). missing_rate is sent as "missing_rate:{stage}:{tier}".
enum UnpricedReason: string implements HasColor, HasLabel
{
    case NoActiveRateVersion = 'no_active_rate_version';
    case PackageOnSite = 'package_on_site';
    case QualityCustom = 'quality_custom';
    case LocationOnRequest = 'location_on_request';
    case MissingRate = 'missing_rate';

    public function getLabel(): string
    {
        return match ($this) {
            self::NoActiveRateVersion => 'No active rate version',
            self::PackageOnSite => 'Package is assessed on site',
            self::QualityCustom => 'Custom quality is assessed on site',
            self::LocationOnRequest => 'Location priced on request',
            self::MissingRate => 'Missing rate line',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::NoActiveRateVersion => 'danger',
            self::PackageOnSite => 'warning',
            self::QualityCustom => 'warning',
            self::LocationOnRequest => 'warning',
            self::MissingRate => 'danger',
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
