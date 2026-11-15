<?php

declare(strict_types=1);

namespace App\Cms\SectionTypes;

/** SS-14 Footer / handover (A.15). Footer columns come from navigation_items (menu "footer"). */
class FooterSection extends BaseSectionType
{
    public static function key(): string
    {
        return 'footer';
    }

    protected static function fields(): array
    {
        return [
            'finale_heading' => 'text',
            'finale_text' => 'textarea',
            'finale_ctas' => ['_list' => ['label' => 'text', 'href' => 'anchor']],
            'finale_media' => 'media',
            'brand_text' => 'textarea',
            'copyright_text' => 'text',
        ];
    }

    public static function defaults(): array
    {
        return [
            'finale_heading' => "Your plot is waiting. Let's plan what it becomes.",
            'finale_text' => 'From an empty plot to a place you call your own - start with an estimate, or tell us about your project and we will take it from there.',
            'finale_ctas' => [
                ['label' => 'Get Construction Estimate', 'href' => '#cost-estimator'],
                ['label' => 'Discuss Your Project', 'href' => '#project-enquiry'],
            ],
            'finale_media' => '@house-facade.jpg',
            'brand_text' => 'Suleman Sons Contractors & Builders plan, estimate, build, renovate and complete residential and commercial properties in Gujranwala, Punjab.',
            'copyright_text' => '© {year} Suleman Sons Contractors & Builders. All rights reserved.',
        ];
    }
}
