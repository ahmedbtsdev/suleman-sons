<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Services\Mail\TemplateRenderer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;

/** Staff invitation (5.4), rendered from the user_invitation email template (9.3). */
class UserInvitationNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $token, public Carbon $expiresAt, public ?string $invitedBy = null) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function url(): string
    {
        return route('invitation.accept', ['token' => $this->token]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        return app(TemplateRenderer::class)->mail('user_invitation', [
            'user' => ['name' => (string) ($notifiable->name ?? '')],
            'invite' => ['url' => $this->url(), 'expires_at' => $this->expiresAt->timezone((string) config('app.timezone'))->format('j M Y, H:i')],
            'invited_by' => ['name' => $this->invitedBy ?? 'An administrator'],
        ]);
    }
}
