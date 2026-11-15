<?php

declare(strict_types=1);

namespace App\Estimator;

use App\Estimator\Contracts\EstimatorConfig;
use App\Settings\EstimatorSettings;
use Brick\Math\BigDecimal;
use Throwable;

/**
 * Adapter: EstimatorConfig over the admin-editable EstimatorSettings (9.1). Bound in
 * LeadsEstimatorServiceProvider. When the settings row is missing (fresh install before the settings
 * migration), every value falls back to the plan defaults in DefaultEstimatorConfig.
 */
final class EstimatorSettingsConfig implements EstimatorConfig
{
    private ?EstimatorSettings $settings;

    private DefaultEstimatorConfig $defaults;

    public function __construct()
    {
        $this->defaults = new DefaultEstimatorConfig;

        try {
            $this->settings = app(EstimatorSettings::class);
        } catch (Throwable) {
            $this->settings = null;
        }
    }

    private function get(string $property, mixed $fallback): mixed
    {
        if ($this->settings === null) {
            return $fallback;
        }

        try {
            return $this->settings->{$property} ?? $fallback;
        } catch (Throwable) {
            return $fallback;
        }
    }

    public function showPrices(): bool
    {
        return (bool) $this->get('show_prices', $this->defaults->showPrices());
    }

    public function maxFloors(): int
    {
        return (int) $this->get('max_floors', $this->defaults->maxFloors());
    }

    public function allowCustomMarla(): bool
    {
        return (bool) $this->get('allow_custom_marla', $this->defaults->allowCustomMarla());
    }

    public function referenceMarlaSqft(): string
    {
        $value = $this->get('reference_marla_sqft', null);
        if ($value === null || $value === '') {
            return $this->defaults->referenceMarlaSqft();
        }

        // The settings property is a float; turn it into an exact decimal string for the engine.
        return (string) Dec::str(BigDecimal::of((string) $value));
    }

    public function coverageSuggestionPct(): int
    {
        return (int) $this->get('coverage_suggestion_pct', $this->defaults->coverageSuggestionPct());
    }

    public function disclaimerText(): string
    {
        return (string) $this->get('disclaimer_text', $this->defaults->disclaimerText());
    }

    public function requestQuoteMessage(): string
    {
        return (string) $this->get('request_quote_message', $this->defaults->requestQuoteMessage());
    }

    public function estimateValidityDays(): int
    {
        return (int) $this->get('estimate_validity_days', $this->defaults->estimateValidityDays());
    }

    public function moneyFormat(): string
    {
        return (string) $this->get('money_format', $this->defaults->moneyFormat());
    }

    public function emailPdfEnabled(): bool
    {
        return (bool) $this->get('email_pdf_enabled', $this->defaults->emailPdfEnabled());
    }

    public function showMaterialPricesPublicly(): bool
    {
        return (bool) $this->get('show_material_prices_publicly', $this->defaults->showMaterialPricesPublicly());
    }

    public function roundingNoteText(): string
    {
        return (string) $this->get('rounding_note_text', $this->defaults->roundingNoteText());
    }

    public function showRoundingNote(): bool
    {
        return (bool) $this->get('show_rounding_note', $this->defaults->showRoundingNote());
    }
}
