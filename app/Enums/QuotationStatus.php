<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/** Appendix D / 7.10: draft → sent → accepted | rejected | expired. */
enum QuotationStatus: string implements HasColor, HasLabel
{
    case Draft = 'draft';
    case Sent = 'sent';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Expired = 'expired';

    public function getLabel(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Sent => 'Sent',
            self::Accepted => 'Accepted',
            self::Rejected => 'Rejected',
            self::Expired => 'Expired',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Sent => 'info',
            self::Accepted => 'success',
            self::Rejected => 'danger',
            self::Expired => 'warning',
        };
    }

    /** Items, totals and terms can only change before the customer has it (a sent quotation is a record). */
    public function isEditable(): bool
    {
        return $this === self::Draft;
    }

    /** Draft or sent: the customer can still act on it. */
    public function isOpen(): bool
    {
        return in_array($this, [self::Draft, self::Sent], true);
    }
}
