<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/** Appendix D / 8.4. */
enum LeadNoteType: string implements HasColor, HasLabel
{
    case Note = 'note';
    case Call = 'call';
    case Whatsapp = 'whatsapp';
    case Email = 'email';
    case Meeting = 'meeting';
    case SiteVisit = 'site_visit';

    public function getLabel(): string
    {
        return (string) __('leads.note_type.'.$this->value);
    }

    public function getColor(): string
    {
        return $this === self::Note ? 'gray' : 'primary';
    }

    /** A note of these types counts as first contact (8.2). */
    public function isContact(): bool
    {
        return in_array($this, [self::Call, self::Whatsapp, self::Email, self::Meeting], true);
    }
}
