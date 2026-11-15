<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/** BACKEND-PLAN 9.1 contact. All empty by default: launch blocker (13.4). */
class ContactSettings extends Settings
{
    // list of row arrays (see 9.1)
    public array $phones;

    public ?string $whatsapp_number_e164;

    public string $whatsapp_default_message;

    // list of row arrays (see 9.1)
    public array $emails;

    public ?string $enquiry_inbox;

    // list of row arrays (see 9.1)
    public array $business_hours;

    public ?string $hours_note;

    public bool $show_floating_whatsapp;

    public static function group(): string
    {
        return 'contact';
    }
}
