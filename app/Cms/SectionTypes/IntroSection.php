<?php

declare(strict_types=1);

namespace App\Cms\SectionTypes;

/** SS-01 Company introduction (A.3b). The services list renders the active services. */
class IntroSection extends BaseSectionType
{
    public static function key(): string
    {
        return 'intro';
    }

    protected static function fields(): array
    {
        return [
            'media' => 'media',
            'media_alt' => 'text',
            'caption_steps' => 'list',
            'statement' => 'text',
            'body' => 'textarea',
            'services_list_label' => 'text',
        ];
    }

    public static function defaults(): array
    {
        return [
            'media' => '@finished-interior.jpg',
            'media_alt' => 'A finished living room with plastered walls and window light falling across the floor',
            'caption_steps' => ['Plot', 'Plan', 'Red structure', 'Grey structure', 'Finish', 'Handover'],
            'statement' => 'From an empty plot to a place you call your own.',
            'body' => 'Suleman Sons are contractors and builders based in Gujranwala, Punjab. We plan, estimate, build, renovate and complete residential and commercial properties, and we stay with you from the first conversation about your plot to the day the keys are handed over. We explain each stage before it starts, so you always know what is being built, why, and what comes next.',
            // {count} = number word of the active services ("seven"), generated at render time.
            'services_list_label' => 'Our {count} services',
        ];
    }
}
