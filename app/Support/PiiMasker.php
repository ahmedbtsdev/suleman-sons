<?php

declare(strict_types=1);

namespace App\Support;

/** PII masking for users without view_lead_pii_unmasked (5.2): "0300•••••67". */
final class PiiMasker
{
    public static function phone(?string $phone): ?string
    {
        if ($phone === null || $phone === '') {
            return $phone;
        }

        $digits = preg_replace('/\s+/', '', $phone) ?? $phone;
        $len = mb_strlen($digits);

        if ($len <= 6) {
            return str_repeat('•', $len);
        }

        return mb_substr($digits, 0, 4).str_repeat('•', $len - 6).mb_substr($digits, -2);
    }

    public static function email(?string $email): ?string
    {
        if ($email === null || $email === '' || ! str_contains($email, '@')) {
            return $email;
        }

        [$local, $domain] = explode('@', $email, 2);

        return mb_substr($local, 0, 1).str_repeat('•', max(1, mb_strlen($local) - 1)).'@'.$domain;
    }

    /** Applies masking unless the current user may see unmasked PII. */
    public static function phoneFor(?string $phone): ?string
    {
        return auth()->user()?->can('view_lead_pii_unmasked') ? $phone : self::phone($phone);
    }
}
