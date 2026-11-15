<?php

declare(strict_types=1);

use Database\Seeders\EmailTemplateSeeder;
use Database\Seeders\NotificationRuleSeeder;
use Illuminate\Database\Migrations\Migration;

/*
 * Track G (M10): the Appendix C templates and the three 9.4 default rules are part of the schema's
 * default state (18.0: "the notification_rules table is created and seeded anyway"), so every
 * environment, the test database included, routes leads exactly like Phase 1 from the first request.
 * Both seeders are create-only (existing rows, i.e. admin edits, are never overwritten) and also run
 * from DatabaseSeeder.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new EmailTemplateSeeder)->run();
        (new NotificationRuleSeeder)->run();
    }

    public function down(): void
    {
        // Rows go with their tables.
    }
};
