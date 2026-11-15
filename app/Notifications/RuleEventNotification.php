<?php

declare(strict_types=1);

namespace App\Notifications;

use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * 9.4: the notification a rule sends for the events that have no dedicated template (status changed,
 * assigned (extra recipients), follow-up due (extra recipients), review submitted, estimate emailed,
 * quotation accepted). Staff only.
 */
class RuleEventNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /** @param list<string> $channels */
    public function __construct(public string $title, public string $body, public ?string $url, public array $channels = ['mail', 'database'])
    {
        $this->afterCommit();
        $this->onQueue('mail');
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return $notifiable instanceof AnonymousNotifiable ? ['mail'] : $this->channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)->subject($this->title)->greeting(' ')->line($this->body);

        if ($this->url !== null) {
            $mail->action('Open', $this->url);
        }

        return $mail->salutation(' ');
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        $notification = FilamentNotification::make()->title($this->title)->body($this->body)->icon('heroicon-o-bell')->info();
        if ($this->url !== null) {
            $notification->actions([Action::make('open')->label('Open')->url($this->url)]);
        }

        return $notification->getDatabaseMessage();
    }
}
