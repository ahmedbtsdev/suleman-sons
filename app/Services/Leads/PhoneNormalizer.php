<?php

declare(strict_types=1);

namespace App\Services\Leads;

/**
 * 8.5: Pakistani mobile numbers to E.164. Accepts 03XXXXXXXXX, +923XXXXXXXXX, 923XXXXXXXXX and
 * 00923XXXXXXXXX after removing spaces, dashes, dots and brackets: the site rule
 * ^(\+923\d{9}|03\d{9})$ plus the 92 / 0092 prefixes.
 */
final class PhoneNormalizer
{
    public static function clean(?string $phone): string
    {
        return (string) preg_replace('/[\s\-\.\(\)]+/u', '', (string) $phone);
    }

    public static function isValid(?string $phone): bool
    {
        return self::toE164($phone) !== null;
    }

    public static function toE164(?string $phone): ?string
    {
        $p = self::clean($phone);

        return match (true) {
            (bool) preg_match('/^03\d{9}$/', $p) => '+92'.substr($p, 1),
            (bool) preg_match('/^\+923\d{9}$/', $p) => $p,
            (bool) preg_match('/^923\d{9}$/', $p) => '+'.$p,
            (bool) preg_match('/^00923\d{9}$/', $p) => '+'.substr($p, 2),
            default => null,
        };
    }

    /** "+923001234567" → "0300 1234567" for display. */
    public static function national(?string $e164): ?string
    {
        if ($e164 === null || ! preg_match('/^\+92(3\d{2})(\d{7})$/', $e164, $m)) {
            return $e164;
        }

        return '0'.$m[1].' '.$m[2];
    }
}
