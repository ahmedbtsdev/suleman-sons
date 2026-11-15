<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/** BACKEND-PLAN 9.1 quotations. default_terms is PLACEHOLDER until the client writes it. */
class QuotationSettings extends Settings
{
    public int $default_validity_days;

    public string $default_terms;

    public ?string $bank_details;

    public ?string $signature_name;

    public bool $show_logo;

    public static function group(): string
    {
        return 'quotations';
    }
}
