<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Services\Mail\RenderedTemplate;
use App\Services\Mail\TemplateRenderer;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** 9.3 "Send test to me": the template as currently edited, with sample data, sent synchronously. */
class TemplateTestNotification extends Notification
{
    public function __construct(public RenderedTemplate $rendered) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return TemplateRenderer::toMailMessage($this->rendered)->subject('[Test] '.$this->rendered->subject);
    }
}
