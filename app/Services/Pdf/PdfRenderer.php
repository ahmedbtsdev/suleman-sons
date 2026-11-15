<?php

declare(strict_types=1);

namespace App\Services\Pdf;

use App\Services\Mail\MailBranding;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Renders the estimate and quotation PDFs (7.10) with barryvdh/laravel-dompdf: A4, the brand logo as a
 * data URI (no remote fetches), the company block from settings, Jost when resources/fonts/Jost-Regular.ttf
 * and Jost-Bold.ttf exist (dompdf font registration via @font-face), otherwise DejaVu Sans (bundled with
 * dompdf, covers "–" and "₨"). Files go to the private disk only.
 */
final class PdfRenderer
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function render(string $view, array $data, string $reference, bool $withLogo = true): string
    {
        File::ensureDirectoryExists(storage_path('fonts'));

        $payload = array_merge($data, [
            'brand' => MailBranding::data(),
            'pdf' => [
                'logo' => $withLogo ? MailBranding::logoDataUri() : null,
                'jost' => self::jost(),
                'reference' => $reference,
            ],
        ]);

        return Pdf::loadView($view, $payload)
            ->setPaper('a4')
            ->setOption(['default_font' => 'DejaVu Sans', 'enable_remote' => false])
            ->output();
    }

    /** Stores the bytes on the private disk and returns the relative path. */
    public function store(string $path, string $bytes): string
    {
        Storage::disk(self::disk())->put($path, $bytes);

        return $path;
    }

    public static function disk(): string
    {
        return (string) config('ss.leads.private_disk', 'local');
    }

    /** @return array{regular: string, bold: string}|null */
    private static function jost(): ?array
    {
        $regular = resource_path('fonts/Jost-Regular.ttf');
        $bold = resource_path('fonts/Jost-Bold.ttf');

        return is_file($regular) && is_file($bold) ? ['regular' => $regular, 'bold' => $bold] : null;
    }
}
