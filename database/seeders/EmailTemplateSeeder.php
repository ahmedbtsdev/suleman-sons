<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Services\Mail\EmailTemplateDefaults;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 9.3 + Appendix C: one row per template key, English only. Create-only: a key that already exists is
 * never overwritten (staff edits survive re-seeding). Query builder inserts, so it also runs from the
 * M10 data migration without model events or activity rows.
 */
class EmailTemplateSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('email_templates')) {
            return;
        }

        $existing = DB::table('email_templates')->pluck('key')->all();
        $now = now();

        foreach (EmailTemplateDefaults::all() as $key => $template) {
            if (in_array($key, $existing, true)) {
                continue;
            }

            DB::table('email_templates')->insert([
                'key' => $key,
                'name' => $template['name'],
                'description' => $template['description'],
                'subject' => json_encode(['en' => $template['subject']], JSON_UNESCAPED_UNICODE),
                'body' => json_encode(['en' => $template['body']], JSON_UNESCAPED_UNICODE),
                'variables' => json_encode(EmailTemplateDefaults::variablesList($key), JSON_UNESCAPED_UNICODE),
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
}
