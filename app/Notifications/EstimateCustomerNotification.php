<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Estimate;
use App\Services\Mail\TemplateRenderer;
use App\Services\Mail\TemplateVariables;
use App\Services\Pdf\PdfRenderer;
use App\Settings\EstimatorSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * 7.10 "Email me a copy": the estimate_customer template with the estimate PDF attached. Sent by the
 * SendEstimateToCustomer job (already queued, so this notification is sent synchronously inside it).
 */
class EstimateCustomerNotification extends Notification
{
    use Queueable;

    public function __construct(public Estimate $estimate, public string $customerName, public string $pdfPath) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        try {
            $disclaimer = (string) app(EstimatorSettings::class)->disclaimer_text;
        } catch (Throwable) {
            $disclaimer = '';
        }

        $mail = app(TemplateRenderer::class)->mail('estimate_customer', [
            'customer' => ['name' => $this->customerName],
            'estimate' => TemplateVariables::customerEstimate($this->estimate),
            'disclaimer' => $disclaimer,
            'company' => TemplateVariables::company(),
        ]);

        $disk = Storage::disk(PdfRenderer::disk());
        if ($disk->exists($this->pdfPath)) {
            $mail->attachData((string) $disk->get($this->pdfPath), $this->estimate->reference.'.pdf', ['mime' => 'application/pdf']);
        }

        return $mail;
    }
}
