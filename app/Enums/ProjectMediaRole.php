<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/** Appendix D ProjectMediaRole. */
enum ProjectMediaRole: string implements HasLabel
{
    case Gallery = 'gallery';
    case Drawing = 'drawing';
    case Before = 'before';
    case After = 'after';
    case Progress = 'progress';

    public function getLabel(): string
    {
        return ucfirst($this->value);
    }
}
