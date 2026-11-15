<?php

declare(strict_types=1);

namespace App\Services\Mail;

use App\Models\MediaAsset;
use App\Settings\BrandingSettings;
use App\Settings\GeneralSettings;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Brand data shared by the mail layout (mail/templated.blade.php) and the PDFs (pdf/*.blade.php): company
 * name, address and public contact lines from settings, the brand colours and the logo. Nothing is
 * invented: empty settings stay empty.
 */
final class MailBranding
{
    /** Read-only original (0.3): used only as a fallback source, never modified. */
    private const FALLBACK_LOGO = 'site/img/logo.png';

    /**
     * @return array{company: string, tagline: string, address: list<string>, contact: list<string>, green: string, gold: string, paper: string, ink: string, logo_url: string}
     */
    public static function data(): array
    {
        $company = TemplateVariables::company();
        $colors = BrandingSettings::DEFAULT_COLORS;
        $address = [];
        $tagline = '';

        try {
            $colors = array_merge($colors, (array) app(BrandingSettings::class)->colors);
        } catch (Throwable) {
            // defaults
        }

        try {
            $general = app(GeneralSettings::class);
            $address = array_values(array_filter(array_map('strval', (array) $general->address_lines)));
            $cityLine = trim(implode(', ', array_filter([(string) $general->city, (string) $general->province])));
            if ($cityLine !== '') {
                $address[] = $cityLine;
            }
            $tagline = (string) ($general->tagline ?? '');
        } catch (Throwable) {
            // empty
        }

        $contact = array_values(array_filter([
            $company['phone'] !== '' ? 'Phone: '.$company['phone'] : null,
            $company['whatsapp'] !== '' ? 'WhatsApp: '.$company['whatsapp'] : null,
            $company['email'] !== '' ? 'Email: '.$company['email'] : null,
        ]));

        return [
            'company' => $company['name'],
            'tagline' => $tagline,
            'address' => $address,
            'contact' => $contact,
            'green' => (string) ($colors['green'] ?? '#0E3B2E'),
            'gold' => (string) ($colors['gold'] ?? '#C9A15B'),
            'paper' => (string) ($colors['paper'] ?? '#F5F6F3'),
            'ink' => (string) ($colors['ink-body'] ?? '#2B3632'),
            'logo_url' => self::logoUrl(),
        ];
    }

    /** Absolute logo URL for emails ('' when no logo exists). */
    public static function logoUrl(): string
    {
        $asset = self::logoAsset();
        if ($asset !== null && ($url = $asset->url()) !== '') {
            return str_starts_with($url, 'http') ? $url : url($url);
        }

        return is_file(public_path(self::FALLBACK_LOGO)) ? asset(self::FALLBACK_LOGO) : '';
    }

    /**
     * The logo as a data: URI for dompdf (no remote fetches, no chroot issues). null when there is none.
     */
    public static function logoDataUri(): ?string
    {
        $path = null;
        $mime = 'image/png';

        $media = self::logoAsset()?->file();
        if ($media !== null) {
            try {
                $disk = Storage::disk($media->disk);
                $relative = $media->getPathRelativeToRoot();
                if ($disk->exists($relative)) {
                    $mime = (string) ($media->mime_type ?: 'image/png');
                    $contents = (string) $disk->get($relative);

                    return self::dataUri($contents, $mime);
                }
            } catch (Throwable) {
                // fall through to the original file
            }
        }

        if (is_file(public_path(self::FALLBACK_LOGO))) {
            $path = public_path(self::FALLBACK_LOGO);
        }

        if ($path === null) {
            return null;
        }

        $contents = (string) file_get_contents($path);

        return self::dataUri($contents, $mime);
    }

    private static function dataUri(string $contents, string $mime): ?string
    {
        // dompdf renders PNG/JPEG/GIF; anything else (e.g. SVG or WebP) is skipped.
        if (! in_array($mime, ['image/png', 'image/jpeg', 'image/gif'], true) || $contents === '') {
            return null;
        }

        // The original logo is 2512×1884 RGBA (3.4 MB): dompdf's per-pixel alpha handling takes ~10 s for it.
        // A copy scaled to 160 px high and flattened onto white renders instantly and looks the same on paper.
        $small = Cache::rememberForever('pdf-logo:'.md5($contents), fn (): ?string => self::shrink($contents));
        if (is_string($small)) {
            return 'data:image/png;base64,'.$small;
        }

        return 'data:'.$mime.';base64,'.base64_encode($contents);
    }

    /** Base64 PNG (no alpha) at most 160 px high, or null when GD is unavailable. */
    private static function shrink(string $contents): ?string
    {
        if (! function_exists('imagecreatefromstring')) {
            return null;
        }

        $source = @imagecreatefromstring($contents);
        if ($source === false) {
            return null;
        }

        $w = imagesx($source);
        $h = imagesy($source);
        $height = min(160, $h);
        $width = max(1, (int) round($w * $height / max(1, $h)));

        $target = imagecreatetruecolor($width, $height);
        imagefill($target, 0, 0, (int) imagecolorallocate($target, 255, 255, 255));
        imagecopyresampled($target, $source, 0, 0, 0, 0, $width, $height, $w, $h);

        ob_start();
        imagepng($target, null, 9);
        $png = (string) ob_get_clean();

        return $png === '' ? null : base64_encode($png);
    }

    private static function logoAsset(): ?MediaAsset
    {
        try {
            $id = app(BrandingSettings::class)->logo_asset_id;

            return $id !== null ? MediaAsset::query()->find($id) : null;
        } catch (Throwable) {
            return null;
        }
    }
}
