<?php

declare(strict_types=1);

namespace App\Cms\SectionTypes;

/** SS-09 Materials & finishing guide (A.11). Entries come from material_guides. */
class MaterialsSection extends BaseSectionType
{
    public static function key(): string
    {
        return 'materials';
    }

    protected static function fields(): array
    {
        return [
            'heading' => 'text',
            'lede' => 'textarea',
            'next_label' => 'text',
            'footer_link' => ['label' => 'text', 'href' => 'anchor'],
        ];
    }

    public static function defaults(): array
    {
        return [
            'heading' => 'Know what goes into your building',
            'lede' => 'A short guide to the materials and choices behind every structure we build, with simple tools to work out your plot and covered area.',
            'next_label' => 'Next guide',
            'footer_link' => ['label' => 'Ask about materials for your build', 'href' => '#project-enquiry'],
        ];
    }
}
