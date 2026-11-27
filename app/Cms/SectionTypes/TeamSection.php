<?php

declare(strict_types=1);

namespace App\Cms\SectionTypes;

/** "Our team" (after How we work). The people come from Team Members (show on site, in order); the first one is featured. */
class TeamSection extends BaseSectionType
{
    public static function key(): string
    {
        return 'team';
    }

    protected static function fields(): array
    {
        return [
            'heading' => 'text',
            'lede' => 'textarea',
            'experience_suffix' => 'text',
            'button_cta' => ['label' => 'text', 'href' => 'anchor'],
        ];
    }

    public static function defaults(): array
    {
        return [
            'heading' => 'The family behind every build',
            'lede' => 'Suleman Sons is run by the people whose name is on the board. Together our leadership brings more than five decades of construction experience to every plot we take on.',
            'experience_suffix' => 'years of experience',
            'button_cta' => ['label' => 'Talk to our team', 'href' => '#project-enquiry'],
        ];
    }
}
