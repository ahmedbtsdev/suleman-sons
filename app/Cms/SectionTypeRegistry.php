<?php

declare(strict_types=1);

namespace App\Cms;

use InvalidArgumentException;

/** Section type key => class (6.3). New sections need a class here plus a Blade partial. */
final class SectionTypeRegistry
{
    /** @var array<string, class-string<SectionTypes\SectionType>> */
    public const TYPES = [
        'hero' => SectionTypes\HeroSection::class,
        'intro' => SectionTypes\IntroSection::class,
        'why' => SectionTypes\WhyChooseSection::class,
        'team' => SectionTypes\TeamSection::class,
        'services' => SectionTypes\ServicesSection::class,
        'journey' => SectionTypes\JourneySection::class,
        'estimator' => SectionTypes\EstimatorSection::class,
        'assistant' => SectionTypes\AssistantSection::class,
        'process' => SectionTypes\ProcessSection::class,
        'portfolio' => SectionTypes\PortfolioSection::class,
        'materials' => SectionTypes\MaterialsSection::class,
        'reviews' => SectionTypes\ReviewsSection::class,
        'service-areas' => SectionTypes\ServiceAreasSection::class,
        'faqs' => SectionTypes\FaqSection::class,
        'enquiry' => SectionTypes\EnquirySection::class,
        'footer' => SectionTypes\FooterSection::class,
    ];

    /**
     * Home page rows in page order: [section key (anchor_id), type, sheet label, nav ground].
     *
     * @var list<array{0: string, 1: string, 2: ?string, 3: string}>
     */
    public const HOME = [
        ['hero', 'hero', null, 'light'],
        ['company-introduction', 'intro', 'SS-01 · About Suleman Sons', 'white'],
        ['why-choose', 'why', 'SS-02 · How we work', 'sage'],
        ['our-team', 'team', 'SS-02 · Our team', 'white'],
        ['construction-services', 'services', 'SS-03 · Construction Services', 'light'],
        ['construction-journey', 'journey', 'SS-04 · Construction Journey', 'light'],
        ['cost-estimator', 'estimator', 'SS-05 · Marla-based estimator', 'white'],
        ['project-assistant', 'assistant', 'SS-06 · Project Assistant', 'sage'],
        ['construction-process', 'process', 'SS-07 · Process', 'dark'],
        ['project-portfolio', 'portfolio', 'SS-08 · Projects', 'charcoal'],
        ['materials-guide', 'materials', 'SS-09 · Materials & guides', 'light'],
        ['customer-reviews', 'reviews', 'SS-10 · Our commitments', 'light'],
        ['service-areas', 'service-areas', 'SS-11 · Service areas', 'white'],
        ['faqs', 'faqs', 'SS-12 · Questions', 'light'],
        ['project-enquiry', 'enquiry', 'SS-13 · Project enquiry', 'white'],
        ['footer', 'footer', 'SS-14 · Handover', 'dark'],
    ];

    /** @return class-string<SectionTypes\SectionType> */
    public static function get(string $type): string
    {
        return self::TYPES[$type] ?? throw new InvalidArgumentException("Unknown section type [{$type}]");
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return array_map(fn (string $class): string => $class::label(), self::TYPES);
    }
}
