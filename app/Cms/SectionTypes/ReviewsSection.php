<?php

declare(strict_types=1);

namespace App\Cms\SectionTypes;

/** SS-10 Commitments / reviews (A.12). Phase 1: mode stays "commitments" (18.0). */
class ReviewsSection extends BaseSectionType
{
    public static function key(): string
    {
        return 'reviews';
    }

    protected static function fields(): array
    {
        return [
            'heading' => 'text',
            'lede' => 'textarea',
            'cta' => ['label' => 'text', 'href' => 'anchor'],
            'mode' => 'select:commitments,reviews,both',
        ];
    }

    public static function defaults(): array
    {
        return [
            'heading' => 'What building with Suleman Sons is like',
            'lede' => 'Our own commitments to every family and business we build for, from the empty plot at the start to the handover at the end.',
            'cta' => ['label' => 'Discuss Your Project', 'href' => '#project-enquiry'],
            'mode' => 'commitments',
        ];
    }
}
