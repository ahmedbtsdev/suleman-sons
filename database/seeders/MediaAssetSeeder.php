<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\MediaAsset;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * BACKEND-PLAN 16.3 step 4: COPIES the read-only originals in public/site/img into the media
 * library (never moves them), with Unsplash credits parsed from CREDITS.txt. The default alt is
 * the first alt the source HTML uses for the file; per-placement alts are content overrides.
 */
class MediaAssetSeeder extends Seeder
{
    /** file => [title, default alt, folder, license, decorative] */
    public const FILES = [
        'house-facade.jpg' => ['House facade', 'A finished white two-storey house with a flat roof, front porch and lawn', 'site', 'unsplash'],
        'finished-interior.jpg' => ['Finished interior', 'A finished living room with plastered walls and window light falling across the floor', 'site', 'unsplash'],
        'site-structure.jpg' => ['Site structure', 'Tied steel reinforcement and shuttering during the red structure stage', 'site', 'unsplash'],
        'commercial-frontage.jpg' => ['Commercial frontage', 'A contemporary commercial building with lit ground floor shopfronts and offices above', 'site', 'unsplash'],
        'logo.png' => ['Logo', 'Suleman Sons Contractors & Builders', 'brand', 'own'],
        // og:image:alt changed per 10.1 (the source alt described a stock photo as the company's building).
        'og-share.png' => ['Share image', 'Suleman Sons Contractors & Builders, Gujranwala', 'brand', 'own'],
    ];

    public static function sourceDir(): string
    {
        return public_path('site/img');
    }

    public function run(): void
    {
        $credits = self::parseCredits();

        foreach (self::FILES as $file => [$title, $alt, $folder, $license]) {
            $path = self::sourceDir().DIRECTORY_SEPARATOR.$file;

            if (! is_file($path)) {
                throw new RuntimeException("Missing source image {$path}");
            }

            $size = getimagesize($path) ?: [null, null];
            $credit = $credits[$file] ?? null;

            $asset = MediaAsset::withTrashed()->firstOrNew(['title' => $title]);
            $asset->fill([
                'folder' => $folder,
                'license' => $license,
                'credit_name' => $credit['photographer'] ?? null,
                'credit_url' => $credit['page'] ?? null,
                'source_url' => $credit['image'] ?? null,
                'width' => $size[0],
                'height' => $size[1],
                'is_decorative' => false,
            ]);
            $asset->setTranslation('alt', 'en', $alt);
            $asset->deleted_at = null;
            $asset->save();

            if ($asset->file() === null) {
                $asset->addMedia($path)
                    ->preservingOriginal()
                    ->usingFileName($file)
                    ->toMediaCollection(MediaAsset::COLLECTION);
            }
        }
    }

    /** @return array<string, array{photographer?: string, page?: string, image?: string}> */
    public static function parseCredits(): array
    {
        $path = self::sourceDir().DIRECTORY_SEPARATOR.'CREDITS.txt';

        if (! is_file($path)) {
            return [];
        }

        $credits = [];
        $current = null;

        foreach (preg_split('/\R/u', (string) file_get_contents($path)) ?: [] as $line) {
            if (preg_match('/^([a-z0-9-]+\.(?:jpg|png))\s*$/i', trim($line), $m)) {
                $current = $m[1];
                $credits[$current] = [];

                continue;
            }

            if ($current !== null && preg_match('/^\s+(Photographer|Photo page|Image URL):\s*(.+)$/u', $line, $m)) {
                $key = ['Photographer' => 'photographer', 'Photo page' => 'page', 'Image URL' => 'image'][$m[1]];
                $credits[$current][$key] = trim($m[2]);
            }
        }

        return $credits;
    }

    public static function asset(string $file): ?MediaAsset
    {
        $title = self::FILES[$file][0] ?? null;

        return $title === null ? null : MediaAsset::query()->where('title', $title)->first();
    }
}
