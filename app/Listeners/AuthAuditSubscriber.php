<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Models\User;
use App\Services\Spam\IpHasher;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\Str;

/** Auth audit (5.3): activity('auth') entries with IP hash + user agent; last login columns. */
class AuthAuditSubscriber
{
    public function onLogin(Login $event): void
    {
        $user = $event->user;

        if ($user instanceof User) {
            $user->forceFill([
                'last_login_at' => now(),
                'last_login_ip_hash' => IpHasher::hash(request()->ip()),
            ])->saveQuietly();
        }

        $this->log('login', 'Logged in', $user instanceof User ? $user : null);
    }

    public function onLogout(Logout $event): void
    {
        $this->log('logout', 'Logged out', $event->user instanceof User ? $event->user : null);
    }

    public function onFailed(Failed $event): void
    {
        $email = (string) ($event->credentials['email'] ?? '');
        $this->log('failed', 'Failed login', $event->user instanceof User ? $event->user : null, [
            'email_hash' => $email !== '' ? sha1(mb_strtolower($email)) : null,
        ]);
    }

    public function onPasswordReset(PasswordReset $event): void
    {
        $this->log('password_reset', 'Password reset', $event->user instanceof User ? $event->user : null);
    }

    public function onLockout(Lockout $event): void
    {
        $this->log('lockout', 'Login lockout', null);
    }

    /** @param array<string, mixed> $extra */
    private function log(string $event, string $description, ?User $user, array $extra = []): void
    {
        $logger = activity('auth')->event($event)->withProperties(array_merge([
            'ip_hash' => IpHasher::hash(request()->ip()),
            'user_agent' => Str::limit((string) request()->userAgent(), 250, ''),
        ], $extra));

        if ($user !== null) {
            $logger->causedBy($user)->performedOn($user);
        }

        $logger->log($description);
    }

    /** @return array<class-string, string> */
    public function subscribe(Dispatcher $events): array
    {
        return [
            Login::class => 'onLogin',
            Logout::class => 'onLogout',
            Failed::class => 'onFailed',
            PasswordReset::class => 'onPasswordReset',
            Lockout::class => 'onLockout',
        ];
    }
}
