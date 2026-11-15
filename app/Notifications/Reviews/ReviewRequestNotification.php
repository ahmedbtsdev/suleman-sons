<?php

declare(strict_types=1);

namespace App\Notifications\Reviews;

use App\Services\Mail\TemplateRenderer;
use App\Services\Mail\TemplateVariables;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * 6.12 / Appendix C review_request_customer: asks the customer of a won lead for a review. Rendered by
 * TemplateRenderer from the editable email_templates row (seeded by EmailTemplateSeeder), inside the
 * branded mail layout.
 */
class ReviewRequestNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public const TEMPLATE = 'review_request_customer';

    public function __construct(public string $customerName, public string $url, public ?string $templateLocale = null)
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
        return app(TemplateRenderer::class)->mail(self::TEMPLATE, [
            'customer' => ['name' => $this->customerName],
            'review' => ['url' => $this->url],
            'company' => TemplateVariables::company(),
        ], $this->templateLocale);
    }
}
