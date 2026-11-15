<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/** Appendix D / 8.2. */
enum LostReason: string implements HasLabel
{
    case Price = 'price';
    case Timing = 'timing';
    case ChoseCompetitor = 'chose_competitor';
    case NotReachable = 'not_reachable';
    case OutOfArea = 'out_of_area';
    case NotSerious = 'not_serious';
    case Other = 'other';

    public function getLabel(): string
    {
        return (string) __('leads.lost_reason.'.$this->value);
    }
}
