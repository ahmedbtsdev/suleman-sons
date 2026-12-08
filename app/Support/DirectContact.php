<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\TeamMember;
use Illuminate\Support\Collection;

/**
 * Call / WhatsApp links for team members with a public phone (owner request 2026-12-08: the CEO's direct
 * contact must be easy to find). Used by the home team section and the contact page CEO block.
 */
final class DirectContact
{
    public const GREETING = 'Assalam o Alaikum %s, I would like to discuss a construction project.';

    /** @return array{tel: string, pretty: string, whatsapp: ?string}|null null while the member has no phone */
    public static function forMember(TeamMember $member): ?array
    {
        $digits = (string) preg_replace('/\D/', '', (string) $member->phone_e164);
        if ($digits === '') {
            return null;
        }

        return [
            'tel' => 'tel:+'.$digits,
            'pretty' => Offices::prettyPhone('+'.$digits),
            'whatsapp' => $member->phone_is_whatsapp
                ? 'https://wa.me/'.$digits.'?text='.rawurlencode(sprintf(self::GREETING, $member->name))
                : null,
        ];
    }

    /** The CEO: the member whose role mentions "Chief Executive", else the first (featured) member. */
    public static function ceo(Collection $team): ?TeamMember
    {
        return $team->first(fn (TeamMember $m): bool => self::isCeo($m)) ?? $team->first();
    }

    public static function isCeo(TeamMember $member): bool
    {
        return str_contains(mb_strtolower((string) $member->t('role_title')), 'chief executive');
    }
}
