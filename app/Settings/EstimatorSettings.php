<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/** BACKEND-PLAN 9.1 estimator display settings (prices hidden by default, 7.9). */
class EstimatorSettings extends Settings
{
    public bool $show_prices;

    public int $max_floors;

    public bool $allow_custom_marla;

    /** PLACEHOLDER: client to confirm which marla standard per-marla rates use. */
    public float $reference_marla_sqft;

    public int $coverage_suggestion_pct;

    public string $disclaimer_text;

    public string $request_quote_message;

    /** PLACEHOLDER: client to verify. */
    public int $estimate_validity_days;

    public string $money_format;

    public bool $email_pdf_enabled;

    public bool $show_material_prices_publicly;

    public string $rounding_note_text;

    public bool $show_rounding_note;

    public static function group(): string
    {
        return 'estimator';
    }
}
