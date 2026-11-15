<?php

declare(strict_types=1);

namespace App\Http\Controllers\Leads;

use App\Actions\Estimates\GenerateEstimatePdf;
use App\Actions\Quotations\GenerateQuotationPdf;
use App\Enums\QuotationStatus;
use App\Http\Controllers\Controller;
use App\Models\Estimate;
use App\Models\Quotation;
use App\Services\Pdf\PdfRenderer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * 7.10: staff download of the estimate and quotation PDFs (private disk). Panel auth + policy (and the
 * lead's row scope for sales). A draft quotation is rendered fresh; a sent one serves the stored copy the
 * customer received.
 */
class DocumentPdfController extends Controller
{
    public function estimate(Request $request, Estimate $estimate, GenerateEstimatePdf $pdf): Response
    {
        Gate::authorize('view', $estimate);
        if ($estimate->lead !== null) {
            Gate::authorize('view', $estimate->lead);
        }

        $bytes = $pdf->bytes($estimate);
        activity('export')->performedOn($estimate)->causedBy($request->user())->event('pdf_downloaded')
            ->log("Downloaded estimate PDF {$estimate->reference}");

        return $this->pdf($bytes, $estimate->reference);
    }

    public function quotation(Request $request, Quotation $quotation, GenerateQuotationPdf $pdf): Response
    {
        Gate::authorize('view', $quotation);

        $disk = Storage::disk(PdfRenderer::disk());
        $bytes = $quotation->status !== QuotationStatus::Draft && $quotation->pdf_path !== null && $disk->exists($quotation->pdf_path)
            ? (string) $disk->get($quotation->pdf_path)
            : $pdf->bytes($quotation);

        activity('export')->performedOn($quotation)->causedBy($request->user())->event('pdf_downloaded')
            ->log("Downloaded quotation PDF {$quotation->reference}");

        return $this->pdf($bytes, $quotation->reference);
    }

    private function pdf(string $bytes, string $reference): Response
    {
        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$reference.'.pdf"',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
