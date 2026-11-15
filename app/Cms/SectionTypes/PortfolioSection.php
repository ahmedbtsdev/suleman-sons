<?php

declare(strict_types=1);

namespace App\Cms\SectionTypes;

/** SS-08 Project portfolio (A.10). Projects come from the projects table. */
class PortfolioSection extends BaseSectionType
{
    public static function key(): string
    {
        return 'portfolio';
    }

    protected static function fields(): array
    {
        return [
            'heading' => 'text',
            'lede' => 'textarea',
            'before_after' => [
                'eyebrow' => 'text',
                'text' => 'textarea',
                'cta' => ['label' => 'text', 'href' => 'anchor'],
                'drawing_label' => 'text',
                'built_label' => 'text',
                'after_media' => 'media',
                'after_media_alt' => 'text',
            ],
            'detail_eyebrow' => 'text',
            'detail_cta_label' => 'text',
        ];
    }

    public static function defaults(): array
    {
        return [
            'heading' => 'The work we build',
            'lede' => 'A look at how we present the work we build, from red and grey structure to finished homes and business premises. Choose a category, open any project for its details, and compare drawing and built side by side.',
            'before_after' => [
                'eyebrow' => 'Drawing / Built',
                'text' => 'A home shown two ways: the line drawing stage, and a finished house. Slide between the drawing and the built result.',
                'cta' => ['label' => 'Discuss Your Project', 'href' => '#project-enquiry'],
                'drawing_label' => 'Drawing',
                'built_label' => 'Built',
                'after_media' => '@house-facade.jpg',
                'after_media_alt' => 'A finished white two-storey house with a flat roof, front porch and lawn',
            ],
            'detail_eyebrow' => 'Project detail',
            'detail_cta_label' => 'Discuss a project like this',
        ];
    }
}
