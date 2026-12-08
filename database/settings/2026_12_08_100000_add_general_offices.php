<?php

declare(strict_types=1);

use App\Services\Content\ContentVersion;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Owner request 2026-12-08: two office locations (Master City and Royal Palm City, Gujranwala) for the
 * top bar, the contact page and the JSON-LD, plus the floating WhatsApp chat button (shown only while a
 * public WhatsApp number is set in Settings → Contact).
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        if (! $this->migrator->exists('general.offices')) {
            $this->migrator->add('general.offices', [
                ['name' => 'Master City', 'address' => 'Master City, Gujranwala, Punjab', 'link' => null, 'embed' => null],
                ['name' => 'Royal Palm City', 'address' => 'Royal Palm City, Gujranwala, Punjab', 'link' => null, 'embed' => null],
            ]);
        }

        $this->migrator->update('contact.show_floating_whatsapp', fn (): bool => true);

        ContentVersion::bump();
    }

    public function down(): void
    {
        $this->migrator->deleteIfExists('general.offices');
    }
};
