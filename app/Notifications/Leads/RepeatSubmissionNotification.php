<?php

declare(strict_types=1);

namespace App\Notifications\Leads;

use App\Models\Lead;
use App\Services\Leads\LeadPresenter;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** 8.5 / 9.4 seeded rule 2: repeat submission → the assignee (database; a rule may add mail). */
class RepeatSubmissionNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /** @param list<string> $channels the rule's channels */
    public function __construct(public Lead $lead, public string $submissionReference, public string $sourceLabel, public array $channels = ['database'])
    {
        $this->afterCommit();
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return $notifiable instanceof AnonymousNotifiable ? ['mail'] : $this->channels;
    }

    private function body(): string
    {
        return "{$this->lead->name} ({$this->lead->reference}) sent another enquiry: {$this->submissionReference}.";
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Repeat enquiry via {$this->sourceLabel}")
            ->greeting(' ')
            ->line($this->body())
            ->action('Open lead', LeadPresenter::url($this->lead))
            ->salutation(' ');
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        return FilamentNotification::make()
            ->title("Repeat enquiry via {$this->sourceLabel}")
            ->body($this->body())
            ->icon('heroicon-o-arrow-path')
            ->warning()
            ->actions([Action::make('open')->label('Open lead')->url(LeadPresenter::url($this->lead))])
            ->getDatabaseMessage();
    }
}
