<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\MediaAsset;

/**
 * width/height attributes as the approved source writes them for each seeded photo (CLS-safe and
 * identical to the design). Other assets use their real pixel size.
 */
final class ImageDims
{
    private const SOURCE = [
        'House facade' => [1600, 1600],
        'Finished interior' => [1200, 900],
        'Site structure' => [1200, 800],
        'Commercial frontage' => [1200, 800],
    ];

    /** @return array{width: ?int, height: ?int} */
    public static function for(?MediaAsset $asset): array
    {
        if ($asset === null) {
            return ['width' => null, 'height' => null];
        }

        [$w, $h] = self::SOURCE[$asset->title] ?? [$asset->width, $asset->height];

        return ['width' => $w, 'height' => $h];
    }
}
