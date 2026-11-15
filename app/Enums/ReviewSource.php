<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/** Appendix D ReviewSource (6.12). */
enum ReviewSource: string implements HasLabel
{
    case ReviewLink = 'review_link';
    case Google = 'google';
    case Facebook = 'facebook';
    case Whatsapp = 'whatsapp';
    case Email = 'email';
    case InPerson = 'in_person';

    public function getLabel(): string
    {
        return match ($this) {
            self::ReviewLink => 'Review link (from a won lead)',
            self::Google => 'Google',
            self::Facebook => 'Facebook',
            self::Whatsapp => 'WhatsApp',
            self::Email => 'Email',
            self::InPerson => 'In person',
        };
    }
}
