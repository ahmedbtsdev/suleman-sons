<?php

declare(strict_types=1);

namespace App\Cms\SectionTypes;

/** SS-11 Service areas (A.12b). Cities come from service_areas. */
class ServiceAreasSection extends BaseSectionType
{
    public static function key(): string
    {
        return 'service-areas';
    }

    protected static function fields(): array
    {
        return [
            'heading' => 'text',
            'lede' => 'textarea',
            'map_label' => 'text',
            'rows' => ['_list' => ['title' => 'text', 'text' => 'textarea']],
            'cta' => ['label' => 'text', 'href' => 'anchor'],
        ];
    }

    public static function defaults(): array
    {
        return [
            'heading' => 'Based in Gujranwala, building across the city',
            'lede' => 'Gujranwala is home. If your plot is elsewhere in Punjab, send us your location and we will tell you whether we can take on your project.',
            'map_label' => 'Base: Gujranwala, Punjab',
            'rows' => [
                ['title' => 'Plots elsewhere in Punjab', 'text' => 'Share the city and area in your enquiry and we will confirm whether it is a location we can serve.'],
                ['title' => 'Building from overseas', 'text' => 'If you are abroad, you can start with the project assistant or the enquiry form, and we will discuss your plot and plans with you remotely.'],
            ],
            'cta' => ['label' => 'Discuss Your Project', 'href' => '#project-enquiry'],
        ];
    }
}
