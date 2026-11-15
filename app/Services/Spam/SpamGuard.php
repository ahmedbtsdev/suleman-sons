<?php

declare(strict_types=1);

namespace App\Services\Spam;

use App\Services\Leads\PhoneNormalizer;
use App\Settings\LeadSettings;
use Throwable;

/**
 * 8.8 content heuristics → spam_score (>= LeadSettings.spam_score_threshold, default 5, is spam).
 *
 * Expected scripts: Latin (incl. Roman Urdu), digits, punctuation, and Arabic script as used for Urdu
 * (U+0600–U+06FF, U+0750–U+077F, U+FB50–U+FDFF, U+FE70–U+FEFF). Urdu text never raises the score;
 * letters of any other script (Cyrillic, CJK, …) count as unexpected.
 *
 * The honeypot and the too-fast timing check are handled by CreateLeadFromSubmission (always spam).
 */
final class SpamGuard
{
    public const POINTS_MANY_URLS = 3;

    public const POINTS_SCRIPT_SOME = 2;

    public const POINTS_SCRIPT_MOSTLY = 5;

    public const POINTS_BLOCKED_PHRASE = 5;

    public const POINTS_BLOCKLIST = 10;

    public const POINTS_NO_TIMING = 2;

    private const EXPECTED_LETTER = '/[\p{Latin}\x{0600}-\x{06FF}\x{0750}-\x{077F}\x{FB50}-\x{FDFF}\x{FE70}-\x{FEFF}]/u';

    /**
     * @param  array{name?: ?string, email?: ?string, phone_e164?: ?string, details?: ?string, other?: list<?string>, form_elapsed_ms?: mixed}  $fields
     * @return array{score: int, reasons: list<string>}
     */
    public function score(array $fields): array
    {
        $settings = $this->settings();
        $score = 0;
        $reasons = [];

        $details = (string) ($fields['details'] ?? '');
        $text = trim(implode(' ', array_filter([
            (string) ($fields['name'] ?? ''), $details, ...array_map('strval', array_filter($fields['other'] ?? [])),
        ])));

        // 1. More than 3 URLs in the details.
        $urls = preg_match_all('~(https?://|www\.)\S+~iu', $details);
        if ($urls > 3) {
            $score += self::POINTS_MANY_URLS;
            $reasons[] = 'urls:'.$urls;
        }

        // 2. Unexpected scripts.
        $ratio = $this->unexpectedScriptRatio($text);
        if ($ratio >= 0.5) {
            $score += self::POINTS_SCRIPT_MOSTLY;
            $reasons[] = 'script:mostly_unexpected';
        } elseif ($ratio >= 0.2) {
            $score += self::POINTS_SCRIPT_SOME;
            $reasons[] = 'script:some_unexpected';
        }

        // 3. Blocked phrases (admin-editable).
        $haystack = mb_strtolower($text);
        foreach ($settings['blocked_phrases'] as $phrase) {
            $phrase = mb_strtolower(trim((string) $phrase));
            if ($phrase !== '' && str_contains($haystack, $phrase)) {
                $score += self::POINTS_BLOCKED_PHRASE;
                $reasons[] = 'phrase';
                break;
            }
        }

        // 4. Email / phone blocklist.
        $email = mb_strtolower(trim((string) ($fields['email'] ?? '')));
        if ($email !== '') {
            foreach ($settings['blocked_emails'] as $blocked) {
                $blocked = mb_strtolower(trim((string) $blocked));
                if ($blocked !== '' && ($email === $blocked || (str_starts_with($blocked, '@') && str_ends_with($email, $blocked)))) {
                    $score += self::POINTS_BLOCKLIST;
                    $reasons[] = 'blocked_email';
                    break;
                }
            }
        }
        $phone = (string) ($fields['phone_e164'] ?? '');
        if ($phone !== '') {
            foreach ($settings['blocked_phones'] as $blocked) {
                if (PhoneNormalizer::toE164((string) $blocked) === $phone) {
                    $score += self::POINTS_BLOCKLIST;
                    $reasons[] = 'blocked_phone';
                    break;
                }
            }
        }

        // 5. A missing / non-numeric form_elapsed_ms is not spam on its own (8.8 step 2).
        if (array_key_exists('form_elapsed_ms', $fields) && ! is_numeric($fields['form_elapsed_ms'])) {
            $score += self::POINTS_NO_TIMING;
            $reasons[] = 'no_timing';
        }

        return ['score' => min(255, $score), 'reasons' => $reasons];
    }

    /** Share of letters that are neither Latin nor Arabic-script (0.0 when the text has no letters). */
    public function unexpectedScriptRatio(string $text): float
    {
        $letters = preg_match_all('/\p{L}/u', $text);
        if ($letters === 0 || $letters === false) {
            return 0.0;
        }
        $expected = (int) preg_match_all(self::EXPECTED_LETTER, $text);

        return ($letters - $expected) / $letters;
    }

    public function threshold(): int
    {
        return $this->settings()['threshold'];
    }

    /** @return array{threshold: int, blocked_phrases: list<string>, blocked_emails: list<string>, blocked_phones: list<string>} */
    private function settings(): array
    {
        try {
            $s = app(LeadSettings::class);

            return [
                'threshold' => max(1, $s->spam_score_threshold),
                'blocked_phrases' => array_values((array) $s->blocked_phrases),
                'blocked_emails' => array_values((array) $s->blocked_emails),
                'blocked_phones' => array_values((array) $s->blocked_phones),
            ];
        } catch (Throwable) {
            return ['threshold' => 5, 'blocked_phrases' => [], 'blocked_emails' => [], 'blocked_phones' => []];
        }
    }
}
