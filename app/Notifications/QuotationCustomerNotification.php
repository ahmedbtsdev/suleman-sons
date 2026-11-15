<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Quotation;
use App\Services\Estimates\EstimatePresenter;
use App\Services\Mail\TemplateRenderer;
use App\Services\Mail\TemplateVariables;
use App\Services\Pdf\PdfRenderer;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Storage;

/**
 * 7.10 "Send to customer": the quotation_customer template with the quotation PDF attached. Sent
 * synchronously by SendQuotation so staff see the real transport error (like 9.2's test email).
 */
class QuotationCustomerNotification extends Notification
{
    use Queueable;

    public function __construct(public Quotation $quotation, public string $pdfPath) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /** @return array<string, mixed> */
    public function templateVariables(): array
    {
        $q = $this->quotation;

        return [
            'customer' => ['name' => (string) $q->lead->name],
            'quotation' => [
                'reference' => (string) $q->reference,
                'total' => EstimatePresenter::formatter()->format((int) $q->total_pkr),
                'valid_until' => (string) $q->valid_until?->format('j M Y'),
            ],
            'company' => TemplateVariables::company(),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = app(TemplateRenderer::class)->mail('quotation_customer', $this->templateVariables(), $this->quotation->lead->locale ?: null);

        $disk = Storage::disk(PdfRenderer::disk());
        if ($disk->exists($this->pdfPath)) {
            $mail->attachData((string) $disk->get($this->pdfPath), $this->quotation->reference.'.pdf', ['mime' => 'application/pdf']);
        }

        return $mail;
    }
}
