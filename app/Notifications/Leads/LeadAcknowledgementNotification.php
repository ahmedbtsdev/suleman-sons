<?php

declare(strict_types=1);

namespace App\Notifications\Leads;

use App\Services\Mail\TemplateRenderer;
use App\Services\Mail\TemplateVariables;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * 8.7: customer acknowledgement (template lead_ack_customer), sent on demand to the email given in
 * the enquiry. Uses the submission reference (8.5), never the lead's. LeadRouter sends it only while the
 * template is active.
 */
class LeadAcknowledgementNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $customerName, public string $reference, public string $projectType, public ?string $templateLocale = null)
    {
        $this->afterCommit();
        $this->onQueue('mail');
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return app(TemplateRenderer::class)->mail('lead_ack_customer', [
            'customer' => ['name' => $this->customerName],
            'lead' => ['reference' => $this->reference, 'project_type' => $this->projectType],
            'company' => TemplateVariables::company(),
        ], $this->templateLocale);
    }
}
