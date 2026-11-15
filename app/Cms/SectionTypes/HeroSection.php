<?php

declare(strict_types=1);

namespace App\Cms\SectionTypes;

/** SS-00 Hero / cover (A.3). The house drawing stays in Blade; its title block and beats are editable. */
class HeroSection extends BaseSectionType
{
    public static function key(): string
    {
        return 'hero';
    }

    protected static function fields(): array
    {
        return [
            'title_block' => 'list',
            'eyebrow' => 'text',
            'headline_line_1' => 'text',
            'headline_line_2' => 'text',
            'subheadline' => 'textarea',
            'primary_cta' => ['label' => 'text', 'href' => 'anchor'],
            'secondary_cta' => ['label' => 'text', 'href' => 'anchor'],
            'beats' => 'list',
            'hero_image' => 'media',
            'hero_image_alt' => 'text',
        ];
    }

    public static function defaults(): array
    {
        return [
            'title_block' => ['Suleman Sons · Contractors & Builders', 'Gujranwala, Punjab', 'Sheet SS-00 · Cover'],
            'eyebrow' => 'Contractors & Builders · Gujranwala, Punjab',
            'headline_line_1' => 'Building Your Vision.',
            'headline_line_2' => 'Constructing Your Future.',
            'subheadline' => 'From planning and cost estimation to complete construction and finishing, bring your next building project to life with Suleman Sons.',
            'primary_cta' => ['label' => 'Get Construction Estimate', 'href' => '#cost-estimator'],
            'secondary_cta' => ['label' => 'Explore Our Services', 'href' => '#construction-services'],
            'beats' => ['Plot', 'Foundation', 'Structure', 'Floors', 'Your building'],
            'hero_image' => '@house-facade.jpg',
            'hero_image_alt' => 'A finished white two-storey house with a flat roof, front porch and lawn',
        ];
    }
}
