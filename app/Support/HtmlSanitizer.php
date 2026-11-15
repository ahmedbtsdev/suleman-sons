<?php

declare(strict_types=1);

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer as SymfonySanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Strict allow-list sanitizer for rich-text fields (15.1): p, br, strong, em, a[href|target|rel],
 * ul, ol, li, h3, h4. symfony/html-sanitizer is already installed (a Filament dependency).
 */
final class HtmlSanitizer
{
    private static ?SymfonySanitizer $sanitizer = null;

    public static function clean(?string $html): string
    {
        if ($html === null || $html === '') {
            return '';
        }

        self::$sanitizer ??= new SymfonySanitizer(
            (new HtmlSanitizerConfig)
                ->allowElement('p')
                ->allowElement('br')
                ->allowElement('strong')
                ->allowElement('em')
                ->allowElement('a', ['href', 'target', 'rel'])
                ->allowElement('ul')
                ->allowElement('ol')
                ->allowElement('li')
                ->allowElement('h3')
                ->allowElement('h4')
                ->allowLinkSchemes(['https', 'http', 'mailto', 'tel'])
                ->allowRelativeLinks()
                ->withMaxInputLength(100_000)
        );

        return self::$sanitizer->sanitize($html);
    }
}
