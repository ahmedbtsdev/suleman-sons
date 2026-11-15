<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/** Appendix D / 8.1 click and funnel tracking (not leads). */
enum TrackingEventType: string implements HasLabel
{
    case WhatsappClick = 'whatsapp_click';
    case PhoneClick = 'phone_click';
    case EmailClick = 'email_click';
    case CtaClick = 'cta_click';
    case EstimatorStarted = 'estimator_started';
    case EstimatorCompleted = 'estimator_completed';
    case AssistantStarted = 'assistant_started';
    case AssistantCompleted = 'assistant_completed';
    case EnquirySubmitted = 'enquiry_submitted';
    case HandoffWhatsapp = 'handoff_whatsapp';
    case HandoffEmail = 'handoff_email';

    public function getLabel(): string
    {
        return ucfirst(str_replace('_', ' ', $this->value));
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $e): string => $e->value, self::cases());
    }
}
