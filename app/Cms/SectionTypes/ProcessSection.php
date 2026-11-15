<?php

declare(strict_types=1);

namespace App\Cms\SectionTypes;

/** SS-07 Construction process (A.8). Steps come from process_steps. */
class ProcessSection extends BaseSectionType
{
    public static function key(): string
    {
        return 'process';
    }

    protected static function fields(): array
    {
        return [
            'heading' => 'text',
            'lede' => 'textarea',
            'label' => 'text',
            'list_label' => 'text',
            'cta' => ['label' => 'text', 'href' => 'anchor'],
        ];
    }

    public static function defaults(): array
    {
        return [
            'heading' => 'From first conversation to handing over the keys',
            'lede' => 'This is the order a typical project follows. Every project is different, so treat it as a guide to what comes next, not a fixed schedule.',
            'label' => 'Illustrative process · Varies by project scope',
            // {Count} = capitalised number word of the active steps ("Thirteen").
            'list_label' => '{Count}-step construction process',
            'cta' => ['label' => 'Discuss Your Project', 'href' => '#project-enquiry'],
        ];
    }
}
