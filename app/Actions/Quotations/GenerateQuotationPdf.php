<?php

declare(strict_types=1);

namespace App\Actions\Quotations;

use App\Models\Quotation;
use App\Services\Estimates\EstimatePresenter;
use App\Services\Pdf\PdfRenderer;
use App\Settings\QuotationSettings;
use Throwable;

/** 7.10 quotation PDF (pdf/quotation.blade.php) on the private disk at quotations/{yyyy}/{reference}.pdf. */
final class GenerateQuotationPdf
{
    public function __construct(private readonly PdfRenderer $renderer) {}

    public function handle(Quotation $quotation): string
    {
        $bytes = $this->bytes($quotation);
        $path = sprintf('quotations/%s/%s.pdf', ($quotation->created_at ?? now())->format('Y'), $quotation->reference);
        $this->renderer->store($path, $bytes);
        $quotation->forceFill(['pdf_path' => $path])->saveQuietly();

        return $path;
    }

    public function bytes(Quotation $quotation): string
    {
        return $this->renderer->render('pdf.quotation', $this->viewData($quotation), (string) $quotation->reference, self::showLogo());
    }

    private static function showLogo(): bool
    {
        try {
            return app(QuotationSettings::class)->show_logo;
        } catch (Throwable) {
            return true;
        }
    }

    /** @return array<string, mixed> */
    public function viewData(Quotation $quotation): array
    {
        $quotation->loadMissing(['lead', 'estimate', 'items']);
        $fmt = EstimatePresenter::formatter();

        try {
            $settings = app(QuotationSettings::class);
            $bank = $settings->bank_details;
            $signature = $settings->signature_name;
        } catch (Throwable) {
            $bank = null;
            $signature = null;
        }

        return [
            'quotation' => $quotation,
            'lead' => $quotation->lead,
            'items' => $quotation->items,
            'estimateReference' => $quotation->estimate?->reference,
            'date' => ($quotation->sent_at ?? $quotation->created_at ?? now())->timezone((string) config('app.timezone'))->format('j M Y'),
            'validUntil' => $quotation->valid_until?->format('j M Y'),
            'bankDetails' => $bank,
            'signatureName' => $signature,
            'money' => fn (mixed $v): string => $fmt->format((string) ($v ?? 0)),
            'number' => fn (mixed $v): string => EstimatePresenter::number($v),
        ];
    }
}
