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
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * 8.7: new lead → the staff chosen by the lead.created notification rules (RuleEngine; the seeded rule is
 * admins + sales with accepts_leads, mail + database, plus NotificationSettings.extra_lead_emails by mail).
 * Mail body: the lead_alert_staff template (TemplateRenderer).
 */
class NewLeadNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /** @param list<string> $channels the rule's channels */
    public function __construct(public Lead $lead, public string $submissionReference, public array $channels = ['mail', 'database'])
    {
        $this->afterCommit();
        $this->onQueue('mail');
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return $notifiable instanceof AnonymousNotifiable ? ['mail'] : $this->channels;
    }

    /** @return array<string, mixed> */
    public function templateVariables(): array
    {
        $this->lead->loadMissing('latestEstimate.package', 'latestEstimate.rateVersion');

        return [
            'lead' => TemplateVariables::lead($this->lead, $this->submissionReference),
            'estimate' => ['summary' => LeadPresenter::estimateSummary($this->lead->latestEstimate)],
            'company' => TemplateVariables::company(),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return app(TemplateRenderer::class)->mail('lead_alert_staff', $this->templateVariables(), $this->lead->locale ?: null);
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        return FilamentNotification::make()
            ->title("New lead {$this->submissionReference}")
            ->body("{$this->lead->name}: {$this->lead->project_type}, {$this->lead->city_location}")
            ->icon('heroicon-o-inbox-arrow-down')
            ->info()
            ->actions([Action::make('open')->label('Open lead')->url(LeadPresenter::url($this->lead))])
            ->getDatabaseMessage();
    }
}
