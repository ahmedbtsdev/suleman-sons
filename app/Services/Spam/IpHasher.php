<?php

declare(strict_types=1);

namespace App\Services\Spam;

/** Privacy: we store HMAC-SHA256(ip, IP_HASH_KEY), never the raw IP (3.4). */
final class IpHasher
{
    public static function hash(?string $ip): ?string
    {
        if ($ip === null || $ip === '') {
            return null;
        }

        $key = (string) (config('ss.ip_hash_key') ?: config('app.key'));

        return hash_hmac('sha256', $ip, $key);
    }
}
