<?php

declare(strict_types=1);

namespace App\Services\Mail;

/** Output of TemplateRenderer: a plain-text subject, the safe HTML body, a text body and the warnings. */
final readonly class RenderedTemplate
{
    /**
     * @param  list<string>  $warnings  unknown placeholders (rendered empty), shown in the editor preview
     */
    public function __construct(
        public string $key,
        public string $subject,
        public string $html,
        public string $text,
        public array $warnings = [],
        public bool $isActive = true,
    ) {}
}
