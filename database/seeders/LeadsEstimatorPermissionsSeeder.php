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
 * Track C: the 5.2 matrix rows for the leads and estimator resources (Lead, FollowUp, Estimate,
 * TrackingEvent, estimator config, RateVersion, MaterialPrice, TestCalculator page and their custom
 * permissions). Idempotent and additive: it creates missing permissions and grants them, never
 * revokes. DatabaseSeeder must call it right after RolesAndPermissionsSeeder (whose syncPermissions
 * would otherwise drop grants that only this seeder knows).
 */
class LeadsEstimatorPermissionsSeeder extends Seeder
{
    public const ESTIMATOR_CONFIG = [
        'ProjectPackage', 'QualityTier', 'Addon', 'PlotPreset', 'MarlaStandard', 'EstimateLocation', 'Material',
    ];

    /** @return array<string, list<string>> role => permission names */
    public static function matrix(): array
    {
        $noDelete = ['delete', 'deleteAny', 'forceDelete', 'forceDeleteAny'];
        $config = fn (array $affixes): array => array_merge(...array_map(fn (string $s): array => P::resource($s, $affixes), self::ESTIMATOR_CONFIG));

        $admin = array_merge(
            array_values(array_diff(P::resource('Lead', P::FULL), ['ForceDelete:Lead', 'ForceDeleteAny:Lead'])),
            ['assign_lead', 'export_leads', 'merge_leads', 'view_lead_pii_unmasked'],
            P::resource('FollowUp', P::FULL),
            P::resource('Estimate', P::FULL),
            P::resource('TrackingEvent', P::READ),
            $config(P::FULL),
            P::resource('RateVersion', P::FULL), ['publish_rate_version', 'verify_rate_version'],
            P::resource('MaterialPrice', P::FULL),
            [P::page('TestCalculator')],
        );

        $sales = array_merge(
            P::resource('Lead', array_values(array_diff(P::FULL, [...$noDelete, 'restore', 'restoreAny']))),
            ['assign_lead', 'view_lead_pii_unmasked'],
            P::resource('FollowUp', P::FULL),
            P::resource('Estimate', array_values(array_diff(P::FULL, $noDelete))),
            P::resource('TrackingEvent', P::READ),
            $config(P::READ),
            P::resource('RateVersion', P::READ),
            [P::page('TestCalculator')],
        );

        $viewer = array_merge(
            P::resource('Lead', P::READ),
            P::resource('FollowUp', P::READ),
            P::resource('Estimate', P::READ),
            P::resource('TrackingEvent', P::READ),
        );

        return [
            UserRole::Admin->value => array_values(array_unique($admin)),
            UserRole::Sales->value => array_values(array_unique($sales)),
            UserRole::Viewer->value => array_values(array_unique($viewer)),
        ];
    }

    /** Every permission this seeder owns (the super_admin set). @return list<string> */
    public static function allPermissions(): array
    {
        return array_values(array_unique(array_merge(
            ...array_values(self::matrix()),
            ...[
                P::resource('Lead', P::FULL),
                ['assign_lead', 'export_leads', 'merge_leads', 'view_lead_pii_unmasked', 'publish_rate_version', 'verify_rate_version'],
            ],
        )));
    }

    public function run(): void
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();

        $existing = Permission::query()->where('guard_name', 'web')->pluck('id', 'name');
        $now = now();
        $missing = collect(self::allPermissions())->reject(fn (string $n): bool => $existing->has($n))
            ->map(fn (string $n): array => ['name' => $n, 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now]);
        foreach ($missing->chunk(200) as $chunk) {
            Permission::query()->insert($chunk->values()->all());
        }

        $registrar->forgetCachedPermissions();
        $ids = Permission::query()->where('guard_name', 'web')->pluck('id', 'name');

        $grant = function (string $roleName, array $permissions) use ($ids): void {
            $role = Role::findOrCreate($roleName, 'web');
            $role->permissions()->syncWithoutDetaching(collect($permissions)->map(fn (string $p) => $ids[$p])->all());
        };

        $grant(UserRole::SuperAdmin->value, self::allPermissions());
        foreach (self::matrix() as $role => $permissions) {
            $grant($role, $permissions);
        }

        $registrar->forgetCachedPermissions();
    }
}
