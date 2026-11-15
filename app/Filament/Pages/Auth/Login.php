<?php

declare(strict_types=1);

namespace App\Filament\Pages\Auth;

use App\Services\Auth\LoginThrottle;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Support\Components\Attributes\Exposed;
use Illuminate\Validation\ValidationException;

/**
 * Custom login (5.3): Filament's own 5/min limit, plus a lockout of 10 failures per
 * email + IP pair in 15 minutes, plus a super_admin alert at 30 failures per email per hour.
 * The lockout message never reveals whether the email exists.
 */
class Login extends BaseLogin
{
    #[Exposed]
    public function authenticate(): ?LoginResponse
    {
        $email = (string) ($this->data['email'] ?? '');
        $ip = request()->ip();
        $throttle = app(LoginThrottle::class);

        if ($email !== '' && $throttle->isLocked($email, $ip)) {
            throw ValidationException::withMessages([
                'data.email' => 'Too many attempts. Try again in '.$throttle->minutesUntilUnlocked($email, $ip).' minutes.',
            ]);
        }

        try {
            $response = parent::authenticate();
        } catch (ValidationException $e) {
            if ($email !== '' && array_key_exists('data.email', $e->errors())) {
                $throttle->recordFailure($email, $ip);
            }

            throw $e;
        }

        if ($response !== null && $email !== '') {
            $throttle->clear($email, $ip);
        }

        return $response;
    }
}
