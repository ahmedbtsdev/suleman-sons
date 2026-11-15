<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Enums\UserRole;
use App\Models\User;
use App\Notifications\RepeatedLoginFailuresNotification;
use App\Services\Spam\IpHasher;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;

/**
 * BACKEND-PLAN 5.3 login lockout:
 * - 10 failures for one email + IP pair within 15 min lock that pair for 15 min;
 * - 30 failures for one email across all IPs within 1 hour alert every super_admin (no lock).
 */
final class LoginThrottle
{
    public const PAIR_MAX = 10;

    public const PAIR_DECAY = 900;

    public const GLOBAL_MAX = 30;

    public const GLOBAL_DECAY = 3600;

    public function pairKey(string $email, ?string $ip): string
    {
        return 'login-lock:'.sha1(mb_strtolower(trim($email))).':'.(IpHasher::hash($ip) ?? 'none');
    }

    public function globalKey(string $email): string
    {
        return 'login-fail-global:'.sha1(mb_strtolower(trim($email)));
    }

    public function isLocked(string $email, ?string $ip): bool
    {
        return RateLimiter::tooManyAttempts($this->pairKey($email, $ip), self::PAIR_MAX);
    }

    public function minutesUntilUnlocked(string $email, ?string $ip): int
    {
        return max(1, (int) ceil(RateLimiter::availableIn($this->pairKey($email, $ip)) / 60));
    }

    public function recordFailure(string $email, ?string $ip): void
    {
        RateLimiter::hit($this->pairKey($email, $ip), self::PAIR_DECAY);

        $globalKey = $this->globalKey($email);
        RateLimiter::hit($globalKey, self::GLOBAL_DECAY);

        if (RateLimiter::attempts($globalKey) === self::GLOBAL_MAX) {
            $admins = User::role(UserRole::SuperAdmin->value)->where('is_active', true)->get();
            Notification::send($admins, new RepeatedLoginFailuresNotification($email, self::GLOBAL_MAX));
        }
    }

    public function clear(string $email, ?string $ip): void
    {
        RateLimiter::clear($this->pairKey($email, $ip));
    }
}
