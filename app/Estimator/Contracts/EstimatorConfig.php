<?php

declare(strict_types=1);

namespace App\Estimator\Contracts;

use App\Estimator\DefaultEstimatorConfig;
use Illuminate\Container\Attributes\Bind;

/**
 * Read-only view of the estimator settings (BACKEND-PLAN 9.1, EstimatorSettings).
 *
 * The estimator never reads the settings class directly. Track A owns App\Settings\EstimatorSettings;
 * the integrator binds this interface to an adapter over it (see docs/BUILD-NOTES-B.md). Until then the
 * container resolves DefaultEstimatorConfig, which returns the plan defaults.
 */
#[Bind(DefaultEstimatorConfig::class)]
interface EstimatorConfig
{
    public function showPrices(): bool;

    public function maxFloors(): int;

    public function allowCustomMarla(): bool;

    /** Decimal string, sq ft per marla used for per-marla rates in dimensions mode (default "225"). */
    public function referenceMarlaSqft(): string;

    public function coverageSuggestionPct(): int;

    public function disclaimerText(): string;

    public function requestQuoteMessage(): string;

    public function estimateValidityDays(): int;

    /** "lakh" or "international". */
    public function moneyFormat(): string;

    public function emailPdfEnabled(): bool;

    public function showMaterialPricesPublicly(): bool;

    public function roundingNoteText(): string;

    public function showRoundingNote(): bool;
}
