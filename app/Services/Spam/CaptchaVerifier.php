<?php

declare(strict_types=1);

namespace App\Services\Spam;

use App\Settings\LeadSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * 8.8 step 4: optional captcha (none | turnstile | recaptcha_v3), verified with Http:: (5 s timeout).
 * When the provider cannot be reached the lead is still accepted, flagged captcha_unverified: a real
 * lead is never lost.
 */
final class CaptchaVerifier
{
    public const DISABLED = 'disabled';

    public const PASSED = 'passed';

    public const FAILED = 'failed';

    public const UNAVAILABLE = 'unavailable';

    public const TURNSTILE_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    public const RECAPTCHA_URL = 'https://www.google.com/recaptcha/api/siteverify';

    public function provider(): string
    {
        try {
            return app(LeadSettings::class)->captcha_provider ?: 'none';
        } catch (Throwable) {
            return 'none';
        }
    }

    /** @return self::DISABLED|self::PASSED|self::FAILED|self::UNAVAILABLE */
    public function verify(Request $request): string
    {
        $provider = $this->provider();
        if (! in_array($provider, ['turnstile', 'recaptcha_v3'], true)) {
            return self::DISABLED;
        }

        $settings = app(LeadSettings::class);
        $isTurnstile = $provider === 'turnstile';
        $secret = $isTurnstile ? $settings->turnstile_secret : $settings->recaptcha_secret;
        if ($secret === null || $secret === '') {
            return self::DISABLED;
        }

        $token = (string) $request->input($isTurnstile ? 'cf-turnstile-response' : 'g-recaptcha-response', '');
        if ($token === '') {
            return self::FAILED;
        }

        try {
            $response = Http::asForm()->timeout(5)->post($isTurnstile ? self::TURNSTILE_URL : self::RECAPTCHA_URL, [
                'secret' => $secret,
                'response' => $token,
                'remoteip' => $request->ip(),
            ]);
        } catch (Throwable $e) {
            Log::channel('leads')->warning('captcha provider unreachable', ['provider' => $provider, 'error' => $e->getMessage()]);

            return self::UNAVAILABLE;
        }

        if (! $response->successful() || ! is_array($response->json())) {
            Log::channel('leads')->warning('captcha provider error', ['provider' => $provider, 'status' => $response->status()]);

            return self::UNAVAILABLE;
        }

        if (! (bool) $response->json('success')) {
            return self::FAILED;
        }

        if (! $isTurnstile && (float) $response->json('score', 0) < (float) $settings->recaptcha_min_score) {
            return self::FAILED;
        }

        return self::PASSED;
    }
}
