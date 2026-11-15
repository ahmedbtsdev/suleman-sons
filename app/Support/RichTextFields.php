<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Faq;
use App\Models\MaterialGuide;
use App\Models\Page;
use App\Models\Project;
use App\Models\Service;
use Illuminate\Database\Eloquent\Model;

/**
 * 15.1: rich-text fields are sanitized on save with the HtmlSanitizer allow-list (output stays
 * sanitized too). Covers the live translatable column and the draft copy in pending_changes, so a
 * draft never stores markup that publishing would put live.
 */
final class RichTextFields
{
    /** @var array<class-string<Model>, list<string>> */
    public const FIELDS = [
        Page::class => ['body'],
        Service::class => ['body'],
        Project::class => ['body'],
        MaterialGuide::class => ['body'],
        Faq::class => ['answer'],
    ];

    public static function register(): void
    {
        foreach (self::FIELDS as $class => $fields) {
            $class::saving(function (Model $model) use ($fields): void {
                self::sanitize($model, $fields);
            });
        }
    }

    /** @param list<string> $fields */
    public static function sanitize(Model $model, array $fields): void
    {
        foreach ($fields as $field) {
            if ($model->isDirty($field) && method_exists($model, 'getTranslations') && method_exists($model, 'setTranslations')) {
                /** @var array<string, mixed> $translations */
                $translations = $model->getTranslations($field);
                $model->setTranslations($field, array_map(fn (mixed $html): mixed => self::clean($html), $translations));
            }
        }

        $pending = $model->getAttribute('pending_changes');
        if (! is_array($pending) || ! is_array($pending['attributes'] ?? null)) {
            return;
        }

        $changed = false;
        foreach ($fields as $field) {
            if (! array_key_exists($field, $pending['attributes'])) {
                continue;
            }
            $value = $pending['attributes'][$field];
            $pending['attributes'][$field] = is_array($value)
                ? array_map(fn (mixed $html): mixed => self::clean($html), $value)
                : self::clean($value);
            $changed = true;
        }

        if ($changed) {
            $model->setAttribute('pending_changes', $pending);
        }
    }

    private static function clean(mixed $html): mixed
    {
        return is_string($html) && $html !== '' ? HtmlSanitizer::clean($html) : $html;
    }
}
