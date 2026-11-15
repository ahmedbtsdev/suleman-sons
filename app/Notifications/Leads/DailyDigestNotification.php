<?php

declare(strict_types=1);

namespace App\Notifications\Leads;

use App\Services\Mail\TemplateRenderer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** 9.1 / template daily_digest_staff: counts, overdue follow-ups and a link to the admin. */
class DailyDigestNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  array{new_leads: int, followups_due: int, overdue: int, won: int}  $counts
     * @param  list<string>  $overdueLines
     */
    public function __construct(public array $counts, public array $overdueLines)
    {
        $this->onQueue('mail');
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $list = $this->overdueLines === [] ? '' : "Overdue follow-ups:\n".implode("\n", array_map(fn (string $l): string => '- '.$l, $this->overdueLines));

        return app(TemplateRenderer::class)->mail('daily_digest_staff', [
            'digest' => $this->counts + ['overdue_list' => $list],
            'admin' => ['url' => url((string) config('ss.admin_path', 'admin'))],
        ]);
    }
}
