<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/** 9.4: the events a notification rule can listen to. */
enum NotificationEvent: string implements HasLabel
{
    case LeadCreated = 'lead.created';
    case LeadRepeatSubmission = 'lead.repeat_submission';
    case LeadAssigned = 'lead.assigned';
    case LeadStatusChanged = 'lead.status_changed';
    case FollowUpDue = 'followup.due';
    case ReviewSubmitted = 'review.submitted';
    case EstimateEmailed = 'estimate.emailed';
    case QuotationAccepted = 'quotation.accepted';

    public function getLabel(): string
    {
        return match ($this) {
            self::LeadCreated => 'New lead',
            self::LeadRepeatSubmission => 'Repeat submission',
            self::LeadAssigned => 'Lead assigned',
            self::LeadStatusChanged => 'Lead status changed',
            self::FollowUpDue => 'Follow-up due',
            self::ReviewSubmitted => 'Review submitted',
            self::EstimateEmailed => 'Estimate emailed to the customer',
            self::QuotationAccepted => 'Quotation accepted',
        };
    }

    /** Events whose context carries a lead, so the lead conditions (source, project type, city, status) apply. */
    public function hasLead(): bool
    {
        return $this !== self::ReviewSubmitted;
    }

    /** 9.4: assign_to_user_id is honoured on lead.created only. */
    public function canAssign(): bool
    {
        return $this === self::LeadCreated;
    }
}
