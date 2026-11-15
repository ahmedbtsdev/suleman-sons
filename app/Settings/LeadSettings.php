<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/** BACKEND-PLAN 9.1 leads and spam protection. Captcha secrets are encrypted. */
class LeadSettings extends Settings
{
    public string $assignment_mode;

    public ?int $last_assigned_user_id;

    public int $duplicate_window_days;

    public string $captcha_provider;

    public ?string $turnstile_site_key;

    public ?string $turnstile_secret;

    public ?string $recaptcha_site_key;

    public ?string $recaptcha_secret;

    public float $recaptcha_min_score;

    public int $spam_score_threshold;

    /** @var list<string> */
    public array $blocked_phrases;

    /** @var list<string> */
    public array $blocked_emails;

    /** @var list<string> */
    public array $blocked_phones;

    public ?int $retention_months_lost;

    public int $min_form_seconds;

    public static function group(): string
    {
        return 'leads';
    }

    /** @return list<string> */
    public static function encrypted(): array
    {
        return ['turnstile_secret', 'recaptcha_secret'];
    }
}
