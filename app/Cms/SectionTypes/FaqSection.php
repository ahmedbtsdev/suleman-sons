<?php

declare(strict_types=1);

namespace App\Cms\SectionTypes;

/** SS-12 FAQs (A.13). Items come from faqs (show_on_home). */
class FaqSection extends BaseSectionType
{
    public static function key(): string
    {
        return 'faqs';
    }

    protected static function fields(): array
    {
        return ['heading' => 'text', 'lede' => 'textarea'];
    }

    public static function defaults(): array
    {
        return [
            'heading' => 'Questions families ask us',
            'lede' => 'Straight answers to the things people most often want to know before they get in touch.',
        ];
    }
}
