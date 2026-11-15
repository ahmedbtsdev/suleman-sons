<?php

declare(strict_types=1);

namespace App\Cms\SectionTypes;

use App\Models\MediaAsset;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Fieldset;
use Illuminate\Support\Str;

/**
 * Builds schema() and rules() from a compact field spec, so each section class only lists its fields.
 *
 * Spec values: 'text' | 'textarea' | 'html' | 'anchor' | 'media' | 'list' (list of strings) |
 * 'select:a,b,c' | ['_list' => [subspec]] (repeater of objects) | [subspec] (group object).
 */
abstract class BaseSectionType implements SectionType
{
    /** @return array<string, mixed> */
    abstract protected static function fields(): array;

    public static function label(): string
    {
        return Str::headline(static::key());
    }

    public static function schema(): array
    {
        return self::build(static::fields());
    }

    public static function rules(): array
    {
        return self::ruleSet(static::fields(), '');
    }

    public static function toApi(array $content, string $locale): array
    {
        $out = [];
        foreach (static::fields() as $name => $spec) {
            $value = $content[$name] ?? null;
            $out[$name] = $spec === 'media' ? self::mediaPayload($value) : $value;
        }

        return $out;
    }

    /** @return array<string, mixed>|null */
    protected static function mediaPayload(mixed $id): ?array
    {
        $asset = is_numeric($id) ? MediaAsset::query()->find((int) $id) : null;

        return $asset === null ? null : [
            'id' => $asset->id,
            'url' => $asset->url(),
            'srcset' => $asset->webpSrcset(),
            'alt' => $asset->altText(),
            'width' => $asset->width,
            'height' => $asset->height,
        ];
    }

    /**
     * @param  array<string, mixed>  $spec
     * @return list<mixed>
     */
    private static function build(array $spec): array
    {
        $components = [];

        foreach ($spec as $name => $type) {
            $label = Str::headline($name);

            if (is_array($type) && isset($type['_list'])) {
                $components[] = Repeater::make($name)->label($label)->schema(self::build($type['_list']))
                    ->reorderable()->collapsible()->defaultItems(0)->columnSpanFull();

                continue;
            }

            if (is_array($type)) {
                $components[] = Fieldset::make($label)->statePath($name)->schema(self::build($type))->columnSpanFull();

                continue;
            }

            $components[] = match (true) {
                $type === 'textarea' => Textarea::make($name)->label($label)->rows(3)->required()->columnSpanFull(),
                $type === 'html' => Textarea::make($name)->label($label)->rows(4)->helperText('Allowed: links, bold, italic.')->columnSpanFull(),
                $type === 'anchor' => TextInput::make($name)->label($label)->required()->maxLength(255)->helperText('Section anchor (e.g. #cost-estimator) or URL.'),
                $type === 'media' => Select::make($name)->label($label)->options(fn (): array => MediaAsset::query()->orderBy('title')->pluck('title', 'id')->all())->searchable(),
                $type === 'list' => Repeater::make($name)->label($label)->simple(TextInput::make('value')->required())->reorderable()->defaultItems(0)->columnSpanFull(),
                str_starts_with((string) $type, 'select:') => Select::make($name)->label($label)->required()
                    ->options(array_combine($o = explode(',', substr((string) $type, 7)), $o)),
                default => TextInput::make($name)->label($label)->required()->maxLength(500),
            };
        }

        return $components;
    }

    /**
     * @param  array<string, mixed>  $spec
     * @return array<string, mixed>
     */
    private static function ruleSet(array $spec, string $prefix): array
    {
        $rules = [];

        foreach ($spec as $name => $type) {
            $key = $prefix.$name;

            if (is_array($type) && isset($type['_list'])) {
                $rules[$key] = ['array'];
                $rules += self::ruleSet($type['_list'], $key.'.*.');
            } elseif (is_array($type)) {
                $rules[$key] = ['array'];
                $rules += self::ruleSet($type, $key.'.');
            } elseif ($type === 'list') {
                $rules[$key] = ['array'];
                $rules[$key.'.*'] = ['string', 'max:500'];
            } elseif ($type === 'media') {
                $rules[$key] = ['nullable', 'integer', 'exists:media_assets,id'];
            } elseif ($type === 'html' || $type === 'textarea') {
                $rules[$key] = ['nullable', 'string', 'max:5000'];
            } else {
                $rules[$key] = ['nullable', 'string', 'max:500'];
            }
        }

        return $rules;
    }
}
