<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Appendix D / 8.2. Keys are fixed; labels are editable in lang/en/leads.php.
 *
 * new -> contacted -> site_visit -> quoted -> won | lost; any open status -> on_hold | spam;
 * lost / on_hold -> contacted (reopen).
 */
enum LeadStatus: string implements HasColor, HasLabel
{
    case New = 'new';
    case Contacted = 'contacted';
    case SiteVisit = 'site_visit';
    case Quoted = 'quoted';
    case Won = 'won';
    case Lost = 'lost';
    case OnHold = 'on_hold';
    case Spam = 'spam';

    public function getLabel(): string
    {
        return (string) __('leads.status.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::New => 'info',
            self::Contacted => 'primary',
            self::SiteVisit, self::Quoted => 'warning',
            self::Won => 'success',
            self::Lost, self::Spam => 'danger',
            self::OnHold => 'gray',
        };
    }

    public function isOpen(): bool
    {
        return ! in_array($this, [self::Won, self::Lost, self::Spam], true);
    }

    public function isClosed(): bool
    {
        return in_array($this, [self::Won, self::Lost], true);
    }

    /** @return list<self> */
    public function allowedTransitions(): array
    {
        $next = match ($this) {
            self::New => [self::Contacted],
            self::Contacted => [self::SiteVisit, self::Quoted, self::Won, self::Lost],
            self::SiteVisit => [self::Quoted, self::Won, self::Lost],
            self::Quoted => [self::Won, self::Lost],
            self::Lost => [self::Contacted],
            self::OnHold => [self::Contacted, self::Spam],
            self::Won, self::Spam => [],
        };

        // Any open status may be put on hold or marked spam.
        if ($this->isOpen() && $this !== self::OnHold) {
            $next[] = self::OnHold;
            $next[] = self::Spam;
        }

        return $next;
    }

    public function canTransitionTo(self $to): bool
    {
        return in_array($to, $this->allowedTransitions(), true);
    }

    /** @return list<string> */
    public static function openValues(): array
    {
        return array_values(array_map(
            fn (self $s): string => $s->value,
            array_filter(self::cases(), fn (self $s): bool => $s->isOpen()),
        ));
    }
}
