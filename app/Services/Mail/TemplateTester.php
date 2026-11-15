<?php

declare(strict_types=1);

namespace App\Services\Mail;

use App\Models\EmailLog;
use App\Notifications\TemplateTestNotification;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * 9.3 editor: renders an (unsaved) subject + body with the sample data and sends it to one staff address
 * synchronously. Returns null on success or the exact transport error (like 9.2). Logged in email_logs.
 */
final class TemplateTester
{
    public function __construct(private readonly TemplateRenderer $renderer, private readonly MailConfigurator $mail) {}

    public function preview(string $subject, string $body): RenderedTemplate
    {
        return $this->renderer->renderString($subject, $body, EmailTemplateDefaults::sampleVariables());
    }

    public function send(string $key, string $subject, string $body, string $to): ?string
    {
        $rendered = $this->renderer->renderString($subject, $body, EmailTemplateDefaults::sampleVariables(), $key);
        $this->mail->apply();
        $error = null;

        try {
            Notification::route('mail', $to)->notifyNow(new TemplateTestNotification($rendered));
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }

        EmailLog::query()->create([
            'template_key' => $key,
            'to_address' => $to,
            'subject' => mb_substr('[Test] '.$rendered->subject, 0, 255),
            'status' => $error === null ? 'sent' : 'failed',
            'error' => $error,
            'sent_at' => now(),
        ]);

        return $error;
    }
}
