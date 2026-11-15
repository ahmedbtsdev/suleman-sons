<?php

declare(strict_types=1);

namespace App\Support\Dashboard;

/** Categorical colours for the dashboard charts (brand green first, then distinguishable hues). */
final class ChartPalette
{
    public const COLORS = ['#0E3B2E', '#C2410C', '#2563EB', '#CA8A04', '#7C3AED', '#0891B2', '#DB2777', '#65A30D', '#64748B', '#9F1239'];

    public static function color(int $index): string
    {
        return self::COLORS[$index % count(self::COLORS)];
    }

    /** @return list<string> */
    public static function take(int $count): array
    {
        return array_map(fn (int $i): string => self::color($i), $count > 0 ? range(0, $count - 1) : []);
    }
}
