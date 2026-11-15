<?php

declare(strict_types=1);

namespace App\Notifications;

use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Alert to every super_admin when one email collects 30 failed logins within an hour (5.3). */
class RepeatedLoginFailuresNotification extends Notification
{
    use Queueable;

    public function __construct(public string $email, public int $failures) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Repeated failed logins for '.$this->email)
            ->line("The account {$this->email} has had {$this->failures} failed login attempts within the last hour, from one or more IP addresses.")
            ->line('No account has been locked. If this was not a staff member, review the activity log.');
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        return FilamentNotification::make()
            ->title('Repeated failed logins')
            ->body("{$this->failures} failed login attempts for {$this->email} within an hour.")
            ->danger()
            ->getDatabaseMessage();
    }
}
