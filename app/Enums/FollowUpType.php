<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/** Appendix D / 8.4. */
enum FollowUpType: string implements HasLabel
{
    case Call = 'call';
    case Whatsapp = 'whatsapp';
    case Visit = 'visit';
    case SendQuote = 'send_quote';
    case Other = 'other';

    public function getLabel(): string
    {
        return (string) __('leads.followup_type.'.$this->value);
    }
}
