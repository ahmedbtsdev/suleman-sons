<?php

declare(strict_types=1);

namespace App\Notifications\Leads;

use App\Models\FollowUp;
use App\Services\Leads\LeadPresenter;
use App\Services\Mail\TemplateRenderer;
use App\Services\Mail\TemplateVariables;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** 8.4: follow-up due → the assignee (database + email template followup_reminder_staff). */
class FollowUpReminderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public FollowUp $followUp)
    {
        $this->afterCommit();
        $this->onQueue('mail');
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    private function due(): string
    {
        return (string) $this->followUp->due_at?->timezone((string) config('app.timezone'))->format('d M Y, H:i');
    }

    public function toMail(object $notifiable): MailMessage
    {
        $f = $this->followUp;

        return app(TemplateRenderer::class)->mail('followup_reminder_staff', [
            'followup' => ['due_at' => $this->due(), 'type' => $f->type->getLabel(), 'note' => (string) ($f->note ?? '')],
            'lead' => TemplateVariables::lead($f->lead),
            'company' => TemplateVariables::company(),
        ]);
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        $f = $this->followUp;

        return FilamentNotification::make()
            ->title("Follow-up due: {$f->lead->name} at {$this->due()}")
            ->body($f->type->getLabel().': '.($f->note ?? ''))
            ->icon('heroicon-o-bell-alert')
            ->warning()
            ->actions([Action::make('open')->label('Open lead')->url(LeadPresenter::url($f->lead))])
            ->getDatabaseMessage();
    }
}
