<?php

declare(strict_types=1);

use App\Services\Content\ContentVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Owner request 2026-12-08: support is available 24/7, Monday to Sunday; team members can have a public
 * phone (CEO etc.) shown as Call / WhatsApp buttons and in the JSON-LD. Create-only: hours are written only
 * while still empty, phone numbers are never invented (entered in the admin).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('team_members', 'phone_e164')) {
            Schema::table('team_members', function (Blueprint $table): void {
                $table->string('phone_e164', 20)->nullable()->after('experience_years');
                $table->boolean('phone_is_whatsapp')->default(true)->after('phone_e164');
            });
        }

        $week = array_map(fn (string $day): array => ['day' => $day, 'open' => '00:00', 'close' => '23:59', 'closed' => false],
            ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun']);
        $this->fillIfEmpty('business_hours', '[]', $week);
        $this->fillIfEmpty('hours_note', 'null', '24/7 support, Monday to Sunday');

        ContentVersion::bump();
    }

    public function down(): void
    {
        // Content stays (create-only). Change the hours in Settings → Contact & hours.
    }

    private function fillIfEmpty(string $name, string $emptyPayload, mixed $value): void
    {
        DB::table('settings')->where('group', 'contact')->where('name', $name)->where('payload', $emptyPayload)
            ->update(['payload' => json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);
    }
};
