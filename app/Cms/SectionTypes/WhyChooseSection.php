<?php

declare(strict_types=1);

namespace App\Cms\SectionTypes;

/** SS-02 Why choose / How we work (A.3c). Icons come from a fixed set (icon_key). */
class WhyChooseSection extends BaseSectionType
{
    public const ICONS = 'workmanship,communication,requirements,cost,materials,coordination';

    public static function key(): string
    {
        return 'why';
    }

    protected static function fields(): array
    {
        return [
            'heading' => 'text',
            'lede' => 'textarea',
            'rows' => ['_list' => ['number' => 'text', 'icon_key' => 'select:'.self::ICONS, 'title' => 'text', 'text' => 'textarea']],
            'inline_media' => 'media',
            'inline_media_alt' => 'text',
            'side_media' => 'media',
            'side_media_alt' => 'text',
            'link_cta' => ['label' => 'text', 'href' => 'anchor'],
            'button_cta' => ['label' => 'text', 'href' => 'anchor'],
        ];
    }

    public static function defaults(): array
    {
        return [
            'heading' => 'Why families trust us with their plot',
            'lede' => 'A house is usually the largest investment a family ever makes. We would rather earn your trust by showing you how we work than by asking for it.',
            'rows' => [
                ['number' => '01', 'icon_key' => 'workmanship', 'title' => 'Workmanship you can inspect', 'text' => 'Straight shuttering, properly tied steel, even brick courses, clean plaster lines and true tile joints. We care about the parts you can see and the parts that get covered.'],
                ['number' => '02', 'icon_key' => 'communication', 'title' => 'Clear communication', 'text' => 'You always know who to speak to, what stage your building is at and what is happening next on site.'],
                ['number' => '03', 'icon_key' => 'requirements', 'title' => 'Your requirements before drawings', 'text' => 'We listen to how your family will live or how your business will work before a single line is drawn.'],
                ['number' => '04', 'icon_key' => 'cost', 'title' => 'Honest cost planning', 'text' => 'Estimates are explained, not guessed. We show you what each stage includes, and labour and material are discussed openly.'],
                ['number' => '05', 'icon_key' => 'materials', 'title' => 'Guided material selection', 'text' => 'We walk you through cement, steel, bricks, tiles and fittings so you choose with understanding, not pressure.'],
                ['number' => '06', 'icon_key' => 'coordination', 'title' => 'Coordination and project updates', 'text' => 'We coordinate the work on site and, where agreed, keep you updated through each stage, including when you are overseas.'],
            ],
            'inline_media' => '@site-structure.jpg',
            'inline_media_alt' => 'Tied steel reinforcement and shuttering during the red structure stage',
            'side_media' => '@site-structure.jpg',
            'side_media_alt' => 'Close-up of tied rebar cages and shuttering edge on a reinforced concrete frame',
            'link_cta' => ['label' => 'See how our estimates work', 'href' => '#cost-estimator'],
            'button_cta' => ['label' => 'Discuss Your Project', 'href' => '#project-enquiry'],
        ];
    }
}
