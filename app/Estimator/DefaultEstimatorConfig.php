<?php

declare(strict_types=1);

namespace App\Estimator;

use App\Estimator\Contracts\EstimatorConfig;

/**
 * Plan defaults for EstimatorSettings (BACKEND-PLAN 9.1). Any value can be overridden through the
 * constructor, which tests and the admin test calculator use ("pretend prices visible").
 */
final class DefaultEstimatorConfig implements EstimatorConfig
{
    public const DEFAULTS = [
        'show_prices' => false,
        'max_floors' => 4,
        'allow_custom_marla' => true,
        'reference_marla_sqft' => '225', // PLACEHOLDER: client to confirm which standard per-marla rates use
        'coverage_suggestion_pct' => 100,
        'disclaimer_text' => 'This is a preliminary estimate, subject to site inspection, drawings, material specifications and final project scope.',
        'request_quote_message' => 'Your areas are ready. Rates depend on your drawings, materials and site, so our team prepares your cost estimate personally. Send your details and we will contact you.',
        'estimate_validity_days' => 15, // PLACEHOLDER
        'money_format' => 'lakh',
        'email_pdf_enabled' => true,
        'show_material_prices_publicly' => false,
        'rounding_note_text' => 'Lines are indicative; the total is rounded and includes contingency.',
        'show_rounding_note' => false,
    ];

    /** @var array<string, mixed> */
    private array $values;

    /**
     * @param  array<string, mixed>  $overrides
     */
    public function __construct(array $overrides = [])
    {
        $this->values = array_merge(self::DEFAULTS, $overrides);
    }

    /**
     * Copy of an existing config with some values replaced.
     *
     * @param  array<string, mixed>  $overrides
     */
    public static function from(EstimatorConfig $config, array $overrides = []): self
    {
        return new self(array_merge([
            'show_prices' => $config->showPrices(),
            'max_floors' => $config->maxFloors(),
            'allow_custom_marla' => $config->allowCustomMarla(),
            'reference_marla_sqft' => $config->referenceMarlaSqft(),
            'coverage_suggestion_pct' => $config->coverageSuggestionPct(),
            'disclaimer_text' => $config->disclaimerText(),
            'request_quote_message' => $config->requestQuoteMessage(),
            'estimate_validity_days' => $config->estimateValidityDays(),
            'money_format' => $config->moneyFormat(),
            'email_pdf_enabled' => $config->emailPdfEnabled(),
            'show_material_prices_publicly' => $config->showMaterialPricesPublicly(),
            'rounding_note_text' => $config->roundingNoteText(),
            'show_rounding_note' => $config->showRoundingNote(),
        ], $overrides));
    }

    public function showPrices(): bool
    {
        return (bool) $this->values['show_prices'];
    }

    public function maxFloors(): int
    {
        return (int) $this->values['max_floors'];
    }

    public function allowCustomMarla(): bool
    {
        return (bool) $this->values['allow_custom_marla'];
    }

    public function referenceMarlaSqft(): string
    {
        return (string) $this->values['reference_marla_sqft'];
    }

    public function coverageSuggestionPct(): int
    {
        return (int) $this->values['coverage_suggestion_pct'];
    }

    public function disclaimerText(): string
    {
        return (string) $this->values['disclaimer_text'];
    }

    public function requestQuoteMessage(): string
    {
        return (string) $this->values['request_quote_message'];
    }

    public function estimateValidityDays(): int
    {
        return (int) $this->values['estimate_validity_days'];
    }

    public function moneyFormat(): string
    {
        return (string) $this->values['money_format'];
    }

    public function emailPdfEnabled(): bool
    {
        return (bool) $this->values['email_pdf_enabled'];
    }

    public function showMaterialPricesPublicly(): bool
    {
        return (bool) $this->values['show_material_prices_publicly'];
    }

    public function roundingNoteText(): string
    {
        return (string) $this->values['rounding_note_text'];
    }

    public function showRoundingNote(): bool
    {
        return (bool) $this->values['show_rounding_note'];
    }
}
