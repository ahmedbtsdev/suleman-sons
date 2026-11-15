<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * BACKEND-PLAN 16.3: every seeder in order; each one is idempotent (content seeders are create-only).
 * DemoDataSeeder never runs from here (`php artisan db:seed --class=DemoDataSeeder`).
 *
 * Seeders of later milestones (EmailTemplateSeeder, NotificationRuleSeeder, SeoSeeder) are called when
 * their class exists, so the order is fixed here and nothing else has to change when they land.
 */
class DatabaseSeeder extends Seeder
{
    /** @var list<string> 16.3 order (class basenames). */
    public const ORDER = [
        // 1. Roles + the 5.2 matrix; track C's leads/estimator rows right after (additive, never revokes).
        'RolesAndPermissionsSeeder',
        'LeadsEstimatorPermissionsSeeder',
        // 2. First super admin (aborts when SEED_SUPER_ADMIN_EMAIL is empty).
        'SuperAdminSeeder',
        // 4 before 3: SettingsSeeder stores the logo/favicon/OG media ids, so the media must exist first.
        'MediaAssetSeeder',
        'SettingsSeeder',
        // 5–8: content.
        'PageSeeder',
        'ConstructionStageSeeder',
        'ServiceSeeder',
        'JourneyChapterSeeder',
        'ProcessStepSeeder',
        'ProjectCategorySeeder',
        'ProjectSeeder',
        'MaterialGuideSeeder',
        'CommitmentSeeder',
        'FaqSeeder',
        'ServiceAreaSeeder',
        'AssistantQuestionSeeder',
        'NavigationSeeder',
        // 9–10: estimator config + PLACEHOLDER rates.
        'EstimatorConfigSeeder',
        'PlaceholderRatesSeeder',
        // 11–12: mail and SEO.
        'EmailTemplateSeeder',
        'NotificationRuleSeeder',
        'SeoSeeder',
    ];

    public function run(): void
    {
        foreach (self::ORDER as $name) {
            $class = __NAMESPACE__.'\\'.$name;

            if (class_exists($class)) {
                $this->call($class);
            }
        }
    }
}
