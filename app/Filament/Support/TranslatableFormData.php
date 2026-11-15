<?php

declare(strict_types=1);

namespace App\Filament\Support;

use Illuminate\Database\Eloquent\Model;

/**
 * spatie/laravel-translatable serializes translatable attributes as the full {locale: value} map.
 * Edit forms work on one locale, so the form gets the current-locale value; saving with
 * fill(['name' => '...']) then writes only that locale (other locales stay untouched).
 */
final class TranslatableFormData
{
    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function forLocale(Model $record, array $data, ?string $locale = null): array
    {
        if (! method_exists($record, 'getTranslatableAttributes')) {
            return $data;
        }

        $locale ??= app()->getLocale();

        foreach ($record->getTranslatableAttributes() as $attribute) {
            if (array_key_exists($attribute, $data)) {
                $data[$attribute] = $record->getTranslation($attribute, $locale, false);
            }
        }

        return $data;
    }
}
