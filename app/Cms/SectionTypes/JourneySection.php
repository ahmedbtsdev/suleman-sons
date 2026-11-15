<?php

declare(strict_types=1);

namespace App\Cms\SectionTypes;

/** SS-04 Construction journey (A.6). Chapters come from journey_chapters. */
class JourneySection extends BaseSectionType
{
    public static function key(): string
    {
        return 'journey';
    }

    protected static function fields(): array
    {
        return [
            'kinetic_text' => 'text',
            'heading' => 'text',
            'lede' => 'textarea',
            'close_text' => 'textarea',
            'close_cta' => ['label' => 'text', 'href' => 'anchor'],
        ];
    }

    public static function defaults(): array
    {
        return [
            'kinetic_text' => 'FROM PLOT TO HOME',
            'heading' => 'What happens to your plot, stage by stage',
            'lede' => 'Every building we deliver passes through the same five chapters. Here is what each one means for you.',
            'close_text' => 'From an empty plot to a place you call your own. Ready to see what yours involves?',
            'close_cta' => ['label' => 'Estimate your own build', 'href' => '#cost-estimator'],
        ];
    }
}
