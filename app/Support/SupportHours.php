<?php

declare(strict_types=1);

namespace App\Support;

use App\Settings\ContactSettings;

/** Business hours helpers (Settings → Contact & hours). Owner request 2026-12-08: support 24/7, Monday to Sunday. */
final class SupportHours
{
    public const DAYS = ['mon' => 'Monday', 'tue' => 'Tuesday', 'wed' => 'Wednesday', 'thu' => 'Thursday', 'fri' => 'Friday', 'sat' => 'Saturday', 'sun' => 'Sunday'];

    /** True when all seven days are open from midnight to (about) midnight. */
    public static function isAlwaysOpen(?ContactSettings $contact = null): bool
    {
        $contact ??= app(ContactSettings::class);
        $open = collect((array) $contact->business_hours)
            ->filter(fn ($h): bool => is_array($h) && empty($h['closed']) && substr((string) ($h['open'] ?? ''), 0, 5) === '00:00'
                && in_array(substr((string) ($h['close'] ?? ''), 0, 5), ['23:59', '24:00', '00:00'], true))
            ->pluck('day')->unique();

        return $open->count() === 7 && $open->diff(array_keys(self::DAYS))->isEmpty();
    }

    /** Short label for CTAs: "24/7 · Monday to Sunday", or null when hours are not set / not 24/7. */
    public static function label(?ContactSettings $contact = null): ?string
    {
        return self::isAlwaysOpen($contact) ? '24/7 · Monday to Sunday' : null;
    }
}
