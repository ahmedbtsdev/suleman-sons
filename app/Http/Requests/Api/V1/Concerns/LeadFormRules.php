<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Concerns;

use App\Services\Leads\PhoneNormalizer;
use Closure;

/**
 * Shared lead-form validation (12.6 / A.14): the site's exact messages, so the form can show the API's
 * field errors verbatim (0.1 rule 7).
 */
trait LeadFormRules
{
    public const MSG_REQUIRED = 'Please fill in this field.';

    public const MSG_PHONE = 'Please enter a Pakistani mobile number, for example 03XX XXXXXXX.';

    public const MSG_EMAIL = 'Please check this email address.';

    /** @return list<mixed> */
    protected function phoneRules(): array
    {
        return ['required', 'string', 'max:30', function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value) || ! PhoneNormalizer::isValid($value)) {
                $fail(self::MSG_PHONE);
            }
        }];
    }

    /**
     * Tracking / spam fields common to enquiries and callbacks.
     *
     * @return array<string, mixed>
     */
    protected function hiddenFieldRules(): array
    {
        return [
            'utm' => ['nullable'],
            'landing_page' => ['nullable', 'string', 'max:2000'],
            'referrer' => ['nullable', 'string', 'max:2000'],
            // Not validated as numeric: a missing or odd value is not spam on its own (8.8 step 2).
            'form_elapsed_ms' => ['nullable'],
            'company_website' => ['nullable', 'string', 'max:500'],
            'cf-turnstile-response' => ['nullable', 'string', 'max:4096'],
            'g-recaptcha-response' => ['nullable', 'string', 'max:4096'],
            'locale' => ['nullable', 'string', 'max:5'],
        ];
    }

    /** "utm" arrives as a JSON string in multipart forms, or as an object in JSON bodies. @return array<string, string> */
    protected function decodedUtm(): array
    {
        $utm = $this->input('utm');
        if (is_string($utm)) {
            $utm = json_decode($utm, true);
        }
        if (! is_array($utm)) {
            return [];
        }

        $out = [];
        foreach ($utm as $key => $value) {
            if (is_string($key) && (is_string($value) || is_numeric($value)) && mb_strlen($key) <= 40) {
                $out[$key] = mb_substr((string) $value, 0, 500);
            }
        }

        return array_slice($out, 0, 20, true);
    }

    /** @return array<string, string> */
    protected function requiredMessages(): array
    {
        return [
            '*.required' => self::MSG_REQUIRED,
            'email.email' => self::MSG_EMAIL,
            'email.max' => self::MSG_EMAIL,
        ];
    }
}
