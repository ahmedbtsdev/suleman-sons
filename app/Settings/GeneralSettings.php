<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/** BACKEND-PLAN 9.1 general: company profile (feeds footer, JSON-LD, PDFs). Never invent facts. */
class GeneralSettings extends Settings
{
    public string $company_name;

    public string $short_name;

    public ?string $legal_name;

    public ?string $tagline;

    public string $description;

    public ?int $founded_year;

    // list of row arrays (see 9.1)
    public array $registration_numbers;

    public string $city;

    public string $province;

    public string $country;

    /** @var list<string> */
    public array $address_lines;

    public ?string $postal_code;

    public ?float $latitude;

    public ?float $longitude;

    public ?string $map_embed_url;

    public ?string $google_maps_url;

    public ?string $google_business_profile_url;

    // office locations: list of {name, address, link?, embed?} rows (App\Support\Offices)
    public array $offices;

    public static function group(): string
    {
        return 'general';
    }
}
