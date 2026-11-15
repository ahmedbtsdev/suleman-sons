<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Support\Permissions as P;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * BACKEND-PLAN 5.2: the five roles and their permissions, exactly as the matrix.
 * Idempotent (findOrCreate + syncPermissions). super_admin receives every permission
 * explicitly (Shield define_via_gate=false) so row-level policy rules still apply to it.
 */
class RolesAndPermissionsSeeder extends Seeder
{
    /** Content resources (5.2 row "Content resources"). */
    public const CONTENT = [
        'Page', 'PageSection', 'Service', 'ConstructionStage', 'JourneyChapter', 'ProcessStep', 'Project',
        'ProjectCategory', 'ProjectMedia', 'MaterialGuide', 'Faq', 'Commitment', 'ServiceArea', 'TeamMember',
        'AssistantQuestion', 'NavigationItem', 'Post', 'PostCategory',
    ];

    /** Estimator configuration resources (built by track B / M6; permissions granted by name). */
    public const ESTIMATOR_CONFIG = [
        'ProjectPackage', 'QualityTier', 'Addon', 'PlotPreset', 'MarlaStandard', 'EstimateLocation', 'Material',
    ];

    public const SEO = ['SeoMeta', 'Redirect', 'NotFoundLog'];

    public const SETTINGS_PAGES_ALL = [
        'ManageGeneralSettings', 'ManageContactSettings', 'ManageSocialSettings', 'ManageBrandingSettings',
        'ManageMailSettings', 'ManageNotificationSettings', 'ManageAnalyticsSettings', 'ManageEstimatorSettings',
        'ManageLeadSettings', 'ManageMaintenanceSettings', 'ManageQuotationSettings', 'ManageSeoSettings',
    ];

    public const OTHER_PAGES = ['TestCalculator', 'Backups', 'RobotsTxtEditor', 'SeoOverview'];

    /** @return array<string, list<string>> role => permission names */
    public static function matrix(): array
    {
        $content = fn (array $affixes): array => self::many(self::CONTENT, $affixes);

        $admin = array_merge(
            P::resource('Lead', P::FULL),
            ['assign_lead', 'export_leads', 'merge_leads', 'view_lead_pii_unmasked'],
            P::resource('FollowUp', P::FULL),
            P::resource('Estimate', P::FULL),
            P::resource('Quotation', P::FULL), ['send_quotation'],
            P::resource('TrackingEvent', P::READ),
            $content(P::FULL), ['publish_content'],
            P::resource('Review', P::FULL), ['verify_review', 'approve_review'],
            P::resource('MediaAsset', P::FULL),
            self::many(self::ESTIMATOR_CONFIG, P::FULL),
            P::resource('RateVersion', P::FULL), ['publish_rate_version', 'verify_rate_version'],
            P::resource('MaterialPrice', P::FULL),
            [P::page('TestCalculator')],
            self::many(self::SEO, P::FULL), [P::page('RobotsTxtEditor'), P::page('SeoOverview')],
            array_map(fn (string $p): string => P::page($p), self::SETTINGS_PAGES_ALL), ['manage_mail_settings'],
            P::resource('NotificationRule', P::FULL),
            P::resource('EmailTemplate', P::FULL),
            P::resource('User', P::FULL), ['invite_user'],
            P::resource('Activity', P::READ),
            [P::page('Backups'), 'run_backup'],
            ['export_static_site'],
            P::resource('EmailLog', P::READ),
        );
        // Lead force delete (GDPR-style purge) is super_admin only.
        $admin = array_values(array_diff($admin, ['ForceDelete:Lead', 'ForceDeleteAny:Lead']));

        $editor = array_merge(
            $content(P::DRAFT), ['publish_content'],
            P::resource('Review', P::READ),
            P::resource('MediaAsset', P::FULL),
            self::many(self::SEO, P::FULL), [P::page('RobotsTxtEditor'), P::page('SeoOverview')],
            // 5.1: "no settings except SEO and branding" (the SEO defaults page holds the robots.txt editor).
            [P::page('ManageBrandingSettings'), P::page('ManageSocialSettings'), P::page('ManageSeoSettings')],
            P::resource('EmailTemplate', ['viewAny', 'view', 'update']),
            P::resource('Activity', P::READ),
        );

        $noDelete = ['delete', 'deleteAny', 'forceDelete', 'forceDeleteAny'];

        $sales = array_merge(
            P::resource('Lead', array_values(array_diff(P::FULL, [...$noDelete, 'restore', 'restoreAny']))),
            ['assign_lead', 'view_lead_pii_unmasked'],
            P::resource('FollowUp', P::FULL),
            P::resource('Estimate', array_values(array_diff(P::FULL, $noDelete))),
            P::resource('Quotation', P::FULL), ['send_quotation'],
            P::resource('TrackingEvent', P::READ),
            $content(P::READ),
            P::resource('Review', ['viewAny', 'view', 'create']),
            P::resource('MediaAsset', P::READ),
            self::many(self::ESTIMATOR_CONFIG, P::READ),
            P::resource('RateVersion', P::READ),
            [P::page('TestCalculator')],
        );

        $viewer = array_merge(
            P::resource('Lead', P::READ),
            P::resource('FollowUp', P::READ),
            P::resource('Estimate', P::READ),
            P::resource('Quotation', P::READ),
            P::resource('TrackingEvent', P::READ),
            $content(P::READ),
            P::resource('Review', P::READ),
            P::resource('MediaAsset', P::READ),
            self::many(self::SEO, P::READ),
            [P::page('SeoOverview')], // 5.2 SEO row: viewer R (the overview is read-only; re-audit needs Update:SeoMeta)
        );

        return [
            UserRole::Admin->value => array_values(array_unique($admin)),
            UserRole::ContentEditor->value => array_values(array_unique($editor)),
            UserRole::Sales->value => array_values(array_unique($sales)),
            UserRole::Viewer->value => array_values(array_unique($viewer)),
        ];
    }

    /** Every permission the app knows (the super_admin set). @return list<string> */
    public static function allPermissions(): array
    {
        $all = array_merge(
            ...array_values(self::matrix()),
            ...[
                P::resource('Lead', P::FULL),
                P::resource('Role', ['viewAny', 'view', 'create', 'update', 'delete']),
                [P::page('Backups'), 'download_backup'],
                P::CUSTOM,
                array_map(fn (string $p): string => P::page($p), array_merge(self::SETTINGS_PAGES_ALL, self::OTHER_PAGES)),
            ],
        );

        return array_values(array_unique($all));
    }

    public function run(): void
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();

        // Bulk insert (findOrCreate per name resets the permission cache every time: O(n^2)).
        $existing = Permission::query()->where('guard_name', 'web')->pluck('id', 'name');
        $now = now();
        $missing = collect(self::allPermissions())
            ->reject(fn (string $name): bool => $existing->has($name))
            ->map(fn (string $name): array => ['name' => $name, 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now]);

        foreach ($missing->chunk(200) as $chunk) {
            Permission::query()->insert($chunk->values()->all());
        }

        $registrar->forgetCachedPermissions();
        $ids = Permission::query()->where('guard_name', 'web')->pluck('id', 'name');

        $sync = function (string $roleName, array $permissions) use ($ids): void {
            $role = Role::findOrCreate($roleName, 'web');
            $role->permissions()->sync(collect($permissions)->map(fn (string $p) => $ids[$p])->all());
        };

        $sync(UserRole::SuperAdmin->value, self::allPermissions());

        foreach (self::matrix() as $role => $permissions) {
            $sync($role, $permissions);
        }

        $registrar->forgetCachedPermissions();
    }

    /**
     * @param  list<string>  $subjects
     * @param  list<string>  $affixes
     * @return list<string>
     */
    private static function many(array $subjects, array $affixes): array
    {
        return array_merge(...array_map(fn (string $s): array => P::resource($s, $affixes), $subjects));
    }
}
