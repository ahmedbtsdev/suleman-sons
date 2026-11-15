<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/** Appendix D MaterialGuideKind. */
enum MaterialGuideKind: string implements HasLabel
{
    case Material = 'material';
    case StageComparison = 'stage_comparison';
    case PlotTools = 'plot_tools';

    public function getLabel(): string
    {
        return match ($this) {
            self::Material => 'Material',
            self::StageComparison => 'Stage comparison',
            self::PlotTools => 'Plot tools',
        };
    }
}
