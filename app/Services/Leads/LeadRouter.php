<?php

declare(strict_types=1);

namespace App\Services\Leads;

use App\Actions\Leads\AssignLead;
use App\Enums\NotificationEvent;
use App\Models\Lead;
use App\Models\User;
use App\Notifications\Leads\LeadAcknowledgementNotification;
use App\Services\Mail\TemplateRenderer;
use App\Services\Notifications\RuleEngine;
use App\Settings\NotificationSettings;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * 8.7: routes a new lead or a repeat submission through the notification rules (9.4, RuleEngine). The
 * seeded rules reproduce the Phase-1 defaults exactly:
 *  1. New lead → admins + sales with accepts_leads (mail + database), plus extra_lead_emails (mail).
 *  2. Repeat submission → the assignee (database); unassigned → the rule-1 roles (database).
 * A new lead is assigned by the first matching rule with assign_to_user_id; otherwise the round robin
 * runs when LeadSettings.assignment_mode=round_robin. Customer acknowledgement (lead_ack_customer) when
 * an email was given, notify_customer_on_enquiry is on and the template is active. Spam never notifies.
 */
final class LeadRouter
{
    public function __construct(private readonly RuleEngine $rules) {}

    /**
     * Staff who receive new-lead alerts (launch checklist 13.4).
     *
     * @return Collection<int, User>
     */
    public function leadRecipients(): Collection
    {
        return $this->rules->potentialRecipients(NotificationEvent::LeadCreated->value);
    }

    public function newLead(Lead $lead, string $submissionReference, ?string $customerEmail): void
    {
        if ($lead->is_spam) {
            return;
        }

        $context = ['lead' => $lead, 'reference' => $submissionReference];
        $plan = $this->rules->evaluate(NotificationEvent::LeadCreated->value, $context);

        if ($plan->assignTo !== null) {
            $this->rules->applyAssignment($plan, $lead);
        } else {
            app(AssignLead::class)->autoAssignIfConfigured($lead);
        }

        $context['lead'] = $lead->fresh() ?? $lead;
        $this->rules->deliver($plan, NotificationEvent::LeadCreated->value, $context);

        $this->acknowledge($lead, $submissionReference, $customerEmail);
    }

    public function repeatSubmission(Lead $lead, string $submissionReference, string $sourceLabel, ?string $customerEmail): void
    {
        if ($lead->is_spam) {
            return;
        }

        $this->rules->dispatch(NotificationEvent::LeadRepeatSubmission->value, [
            'lead' => $lead,
            'reference' => $submissionReference,
            'source_label' => $sourceLabel,
        ]);

        $this->acknowledge($lead, $submissionReference, $customerEmail);
    }

    private function acknowledge(Lead $lead, string $reference, ?string $email): void
    {
        if ($email === null || $email === '' || ! $this->notifyCustomer() || ! app(TemplateRenderer::class)->isActive('lead_ack_customer')) {
            return;
        }

        Notification::route('mail', $email)->notify(new LeadAcknowledgementNotification($lead->name, $reference, $lead->project_type, $lead->locale ?: null));
    }

    private function notifyCustomer(): bool
    {
        try {
            return app(NotificationSettings::class)->notify_customer_on_enquiry;
        } catch (Throwable) {
            return true;
        }
    }
}
