<?php

declare(strict_types=1);

namespace App\Cms\SectionTypes;

use Filament\Forms\Components\Field;
use Filament\Schemas\Components\Component;

/** BACKEND-PLAN 6.3: one class per home-page section type. */
interface SectionType
{
    public static function key(): string;

    public static function label(): string;

    /** @return array<int, Component|Field> bound to content.{locale}.* */
    public static function schema(): array;

    /** @return array<string, mixed> seed/default content (en); media as "@file.jpg" (resolved by the seeder) */
    public static function defaults(): array;

    /** @return array<string, mixed> server-side validation of the content JSON (Laravel rules, dot keys) */
    public static function rules(): array;

    /**
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    public static function toApi(array $content, string $locale): array;
}
