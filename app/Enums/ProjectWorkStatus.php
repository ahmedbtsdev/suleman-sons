<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/** Appendix D ProjectWorkStatus. */
enum ProjectWorkStatus: string implements HasLabel
{
    case Completed = 'completed';
    case InProgress = 'in_progress';
    case Planned = 'planned';

    public function getLabel(): string
    {
        return match ($this) {
            self::Completed => 'Completed',
            self::InProgress => 'In progress',
            self::Planned => 'Planned',
        };
    }
}
