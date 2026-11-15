<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 9.4 seeded rules, i.e. the Phase-1 hard-coded LeadRouter behaviour expressed as data:
 *  1. All new leads → admins + sales with accepts_leads (mail + database) + NotificationSettings.extra_lead_emails.
 *  2. Repeat submission → the assignee (database); unassigned → the rule-1 roles (database).
 *  3. Review submitted → admins (database).
 * Create-only by name: an edited or disabled rule is never reset.
 */
class NotificationRuleSeeder extends Seeder
{
    /** @return list<array{name: string, event: string, conditions: ?array<string, mixed>, actions: array<string, mixed>, sort: int}> */
    public static function defaults(): array
    {
        return [
            [
                'name' => 'All new leads → admins + sales (mail + database)',
                'event' => 'lead.created',
                'conditions' => null,
                'actions' => [
                    'notify_roles' => ['admin', 'sales'],
                    'channels' => ['mail', 'database'],
                    'include_extra_lead_emails' => true,
                ],
                'sort' => 100,
            ],
            [
                'name' => 'Repeat submission → assignee (database)',
                'event' => 'lead.repeat_submission',
                'conditions' => null,
                'actions' => [
                    'notify_assignee' => true,
                    'unassigned_notify_roles' => ['admin', 'sales'],
                    'channels' => ['database'],
                ],
                'sort' => 100,
            ],
            [
                'name' => 'Review submitted → admins (database)',
                'event' => 'review.submitted',
                'conditions' => null,
                'actions' => [
                    'notify_roles' => ['admin'],
                    'channels' => ['database'],
                ],
                'sort' => 100,
            ],
        ];
    }

    public function run(): void
    {
        if (! Schema::hasTable('notification_rules')) {
            return;
        }

        $existing = DB::table('notification_rules')->pluck('name')->all();
        $now = now();

        foreach (self::defaults() as $rule) {
            if (in_array($rule['name'], $existing, true)) {
                continue;
            }

            DB::table('notification_rules')->insert([
                'name' => $rule['name'],
                'event' => $rule['event'],
                'conditions' => $rule['conditions'] === null ? null : json_encode($rule['conditions']),
                'actions' => json_encode($rule['actions']),
                'stop_processing' => false,
                'is_active' => true,
                'sort' => $rule['sort'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
}
