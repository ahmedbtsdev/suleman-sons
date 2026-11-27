<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/** Appendix D / 8.1. */
enum LeadSource: string implements HasColor, HasLabel
{
    /** Sources an API enquiry may claim (8.1). */
    public const API_ENQUIRY = ['enquiry_form', 'estimator', 'assistant', 'service', 'contact_page'];

    case EnquiryForm = 'enquiry_form';
    case Estimator = 'estimator';
    case Assistant = 'assistant';
    case Service = 'service';
    case ContactPage = 'contact_page';
    case Callback = 'callback';
    case Whatsapp = 'whatsapp';
    case Phone = 'phone';
    case WalkIn = 'walk_in';
    case Referral = 'referral';
    case Other = 'other';

    public function getLabel(): string
    {
        return (string) __('leads.source.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::EnquiryForm => 'primary',
            self::Estimator => 'warning',
            self::Assistant => 'info',
            self::Service => 'success',
            self::ContactPage => 'primary',
            self::Callback => 'danger',
            default => 'gray',
        };
    }

    /** Sources staff pick when creating a lead by hand. @return array<string, string> */
    public static function manualOptions(): array
    {
        $out = [];
        foreach ([self::Whatsapp, self::Phone, self::WalkIn, self::Referral, self::Other] as $case) {
            $out[$case->value] = $case->getLabel();
        }

        return $out;
    }
}
