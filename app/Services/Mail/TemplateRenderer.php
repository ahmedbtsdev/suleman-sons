<?php

declare(strict_types=1);

namespace App\Services\Mail;

use App\Models\EmailTemplate;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Stringable;
use Throwable;

/**
 * BACKEND-PLAN 9.3 / test 47: safe placeholder replacement only.
 *
 *  - `{{ dot.path }}` reads a whitelisted array (TemplateVariables); values are HTML-escaped.
 *  - DB content is NEVER Blade-compiled: `@php`, `{!! !!}` and `{{ 7*7 }}` stay inert (the last one is not a
 *    valid path, so it renders empty and is reported as a warning, never "49").
 *  - The Markdown is converted with CommonMark (html_input: strip, unsafe links off). Placeholders are swapped
 *    for opaque tokens before the conversion and for their escaped values after it, so a value can never
 *    inject Markdown or HTML. A value used as a link target must be an http(s)/mailto/tel URL.
 *  - The subject is plain text (no escaping; mail headers are encoded by the mailer).
 */
final class TemplateRenderer
{
    private const PLACEHOLDER = '/\{\{\s*(.*?)\s*\}\}/s';

    private const PATH = '/^[A-Za-z_][A-Za-z0-9_]*(\.[A-Za-z0-9_]+)*$/';

    /**
     * @param  array<string, mixed>  $vars
     */
    public function render(string $key, array $vars, ?string $locale = null): RenderedTemplate
    {
        $locale ??= app()->getLocale();
        [$subject, $body, $active] = $this->source($key, $locale);

        return $this->renderString($subject, $body, $vars, $key, $active);
    }

    /**
     * Renders a subject + body that are not (yet) saved: the editor preview and "Send test".
     *
     * @param  array<string, mixed>  $vars
     */
    public function renderString(string $subject, string $body, array $vars, string $key = 'preview', bool $active = true): RenderedTemplate
    {
        $flat = self::flatten($vars);
        $warnings = [];

        $subjectOut = (string) preg_replace_callback(self::PLACEHOLDER, function (array $m) use ($flat, &$warnings): string {
            return $this->lookup($m[1], $flat, $warnings);
        }, $subject);
        $subjectOut = trim((string) preg_replace('/\s+/', ' ', $subjectOut));

        $nonce = 'x'.Str::lower(Str::random(10));
        $tokens = [];
        $tokenised = (string) preg_replace_callback(self::PLACEHOLDER, function (array $m) use ($flat, &$warnings, &$tokens, $nonce): string {
            $token = $nonce.count($tokens).'x';
            $tokens[$token] = $this->lookup($m[1], $flat, $warnings);

            return $token;
        }, $body);

        $html = Str::markdown($tokenised, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'renderer' => ['soft_break' => "<br>\n"],
        ]);

        // Link targets: only real URLs survive.
        $html = (string) preg_replace_callback('/href="([^"]*)"/', function (array $m) use ($tokens): string {
            $url = strtr(html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5), $tokens);

            return preg_match('#^(https?://|mailto:|tel:)#i', trim($url)) === 1
                ? 'href="'.e(trim($url)).'"'
                : 'href="#"';
        }, $html);

        $escaped = array_map(fn (string $v): string => nl2br(e($v), false), $tokens);
        $html = strtr($html, $escaped);
        // Paragraphs left empty by an empty value.
        $html = trim((string) preg_replace('#<p>\s*</p>\s*#', '', $html));

        $text = trim((string) preg_replace("/\n{3,}/", "\n\n", strtr($tokenised, $tokens)));

        return new RenderedTemplate($key, $subjectOut, $html, $text, array_values(array_unique($warnings)), $active);
    }

    /**
     * Customer templates (EmailTemplateDefaults::CUSTOMER_KEYS) are sent only while active (8.7).
     */
    public function isActive(string $key): bool
    {
        if (! in_array($key, EmailTemplateDefaults::CUSTOMER_KEYS, true)) {
            return true;
        }

        return $this->source($key, app()->getLocale())[2];
    }

    /**
     * A MailMessage with the rendered template inside the branded layout (mail/templated.blade.php).
     *
     * @param  array<string, mixed>  $vars
     */
    public function mail(string $key, array $vars, ?string $locale = null): MailMessage
    {
        return self::toMailMessage($this->render($key, $vars, $locale));
    }

    public static function toMailMessage(RenderedTemplate $rendered): MailMessage
    {
        return (new MailMessage)
            ->subject($rendered->subject)
            ->view(['html' => 'mail.templated', 'text' => 'mail.templated-text'], [
                'content' => new HtmlString($rendered->html),
                'plain' => $rendered->text,
                'brand' => MailBranding::data(),
                'templateKey' => $rendered->key,
            ]);
    }

    /** @return array{0: string, 1: string, 2: bool} subject, body, active */
    private function source(string $key, string $locale): array
    {
        $template = null;
        try {
            if (Schema::hasTable('email_templates')) {
                $template = EmailTemplate::query()->where('key', $key)->first();
            }
        } catch (Throwable) {
            $template = null;
        }

        if ($template !== null) {
            return [
                (string) $template->getTranslation('subject', $locale, true),
                (string) $template->getTranslation('body', $locale, true),
                $template->is_active,
            ];
        }

        $default = EmailTemplateDefaults::get($key) ?? throw new InvalidArgumentException("Unknown email template [{$key}].");

        return [$default['subject'], $default['body'], true];
    }

    /**
     * @param  array<string, string>  $flat
     * @param  list<string>  $warnings
     */
    private function lookup(string $name, array $flat, array &$warnings): string
    {
        $name = trim($name);

        if (preg_match(self::PATH, $name) === 1 && array_key_exists($name, $flat)) {
            return $flat[$name];
        }

        $warnings[] = 'Unknown placeholder {{ '.$name.' }} (rendered empty).';

        return '';
    }

    /**
     * Nested arrays to dot paths; only scalars and Stringables become values.
     *
     * @param  array<array-key, mixed>  $vars
     * @return array<string, string>
     */
    public static function flatten(array $vars, string $prefix = ''): array
    {
        $flat = [];
        foreach ($vars as $key => $value) {
            $path = $prefix.(string) $key;
            if (is_array($value)) {
                $flat += self::flatten($value, $path.'.');
            } elseif (is_bool($value)) {
                $flat[$path] = $value ? 'Yes' : 'No';
            } elseif (is_scalar($value) || $value instanceof Stringable) {
                $flat[$path] = (string) $value;
            } elseif ($value === null) {
                $flat[$path] = '';
            }
        }

        return $flat;
    }
}
