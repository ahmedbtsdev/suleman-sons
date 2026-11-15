<?php

declare(strict_types=1);

namespace App\Notifications\Leads;

use App\Models\Lead;
use App\Services\Leads\LeadPresenter;
use App\Services\Mail\TemplateRenderer;
use App\Services\Mail\TemplateVariables;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** 8.3: assignment notifies the new assignee (database + email template lead_assigned_staff). */
class LeadAssignedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Lead $lead, public string $assignedByName)
    {
        $this->afterCommit();
        $this->onQueue('mail');
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return app(TemplateRenderer::class)->mail('lead_assigned_staff', [
            'lead' => TemplateVariables::lead($this->lead),
            'assigned_by' => ['name' => $this->assignedByName],
            'company' => TemplateVariables::company(),
        ]);
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        return FilamentNotification::make()
            ->title("Lead {$this->lead->reference} assigned to you")
            ->body("{$this->assignedByName} assigned you {$this->lead->name} ({$this->lead->project_type}, {$this->lead->city_location}).")
            ->icon('heroicon-o-user-plus')
            ->success()
            ->actions([Action::make('open')->label('Open lead')->url(LeadPresenter::url($this->lead))])
            ->getDatabaseMessage();
    }
}
