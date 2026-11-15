<?php

declare(strict_types=1);

namespace App\Cms\SectionTypes;

/** SS-05 Cost estimator texts (A.6b). Tile options stay in the Blade partial until bound to the estimator tables (M7). */
class EstimatorSection extends BaseSectionType
{
    public static function key(): string
    {
        return 'estimator';
    }

    protected static function fields(): array
    {
        return [
            'heading' => 'text',
            'lede' => 'textarea',
            'step_labels' => 'list',
            'step_questions' => 'list',
            'marla_help' => 'textarea',
            'covered_help' => 'text',
            'custom_quality_label' => 'text',
            'other_requirement_label' => 'text',
            'results_heading' => 'text',
            'no_rates_text' => 'textarea',
            'no_rates_cta' => 'text',
            'prelim_disclaimer' => 'textarea',
            'buttons' => ['edit' => 'text', 'restart' => 'text', 'quote' => 'text', 'back' => 'text', 'continue' => 'text'],
        ];
    }

    public static function defaults(): array
    {
        return [
            'heading' => 'Work out the size of your build',
            'lede' => 'Six short steps. Tell us about your plot and your plans, and see your plot area, covered area and a stage-wise breakdown of the work, drawn to scale as you go.',
            'step_labels' => ['Project Type', 'Plot Size', 'Building Details', 'Construction Quality', 'Additional Requirements', 'Results'],
            'step_questions' => [
                'What are you planning to build?',
                'How big is your plot, and which marla standard does your society use?',
                'Floors, covered area and the rooms you need.',
                'The level of finish you have in mind.',
                'Anything else you want included.',
                'Your areas and scope, ready to send for a detailed estimate.',
            ],
            'marla_help' => "Marla size varies between housing societies. Choose your society's standard or enter your plot's real dimensions.",
            'covered_help' => 'Suggested from your plot area - edit to your design',
            'custom_quality_label' => 'Describe the finish you want',
            'other_requirement_label' => 'Other requirement',
            'results_heading' => 'SS-05.6 · Your build',
            'no_rates_text' => 'Your areas are ready. Rates depend on your drawings, materials and site, so our team prepares your cost estimate personally. Send your details and we will contact you.',
            'no_rates_cta' => 'Request my detailed estimate',
            'prelim_disclaimer' => 'This is a preliminary estimate, subject to site inspection, drawings, material specifications and final project scope.',
            'buttons' => ['edit' => 'Edit details', 'restart' => 'Restart', 'quote' => 'Request Detailed Quotation', 'back' => 'Back', 'continue' => 'Continue'],
        ];
    }
}
