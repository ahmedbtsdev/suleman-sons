<?php

declare(strict_types=1);

use App\Models\User;
use Database\Seeders\AssistantQuestionSeeder;
use Database\Seeders\CommitmentSeeder;
use Database\Seeders\FaqSeeder;
use Database\Seeders\JourneyChapterSeeder;
use Database\Seeders\LeadsEstimatorPermissionsSeeder;
use Database\Seeders\MaterialGuideSeeder;
use Database\Seeders\MediaAssetSeeder;
use Database\Seeders\NavigationSeeder;
use Database\Seeders\PageSeeder;
use Database\Seeders\ProcessStepSeeder;
use Database\Seeders\ProjectCategorySeeder;
use Database\Seeders\ProjectSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\ServiceAreaSeeder;
use Database\Seeders\ServiceSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

if (! function_exists('seedRoles')) {
    /** Seeds the five roles and the 5.2 permission matrix (same two seeders, same order as DatabaseSeeder). */
    function seedRoles(): void
    {
        (new RolesAndPermissionsSeeder)->run();
        (new LeadsEstimatorPermissionsSeeder)->run();
    }
}

if (! function_exists('seedSite')) {
    /**
     * Seeds roles, media (files on a fake disk, conversions not run), settings and every content
     * seeder, exactly like DatabaseSeeder does for content (16.3 steps 1, 3–8).
     */
    function seedSite(): void
    {
        Storage::fake('public');
        Queue::fake();

        if (Role::query()->count() === 0) {
            seedRoles();
        }

        $seeders = [
            MediaAssetSeeder::class,
            SettingsSeeder::class,
            PageSeeder::class,
            'Database\\Seeders\\ConstructionStageSeeder',
            'Database\\Seeders\\EstimatorConfigSeeder', // M7: the estimator tiles are rendered from these tables
            ServiceSeeder::class,
            JourneyChapterSeeder::class,
            ProcessStepSeeder::class,
            ProjectCategorySeeder::class,
            ProjectSeeder::class,
            MaterialGuideSeeder::class,
            CommitmentSeeder::class,
            FaqSeeder::class,
            ServiceAreaSeeder::class,
            AssistantQuestionSeeder::class,
            NavigationSeeder::class,
            'Database\\Seeders\\SeoSeeder', // M11: home meta (10.1)
        ];

        foreach ($seeders as $class) {
            if (class_exists($class)) {
                (new $class)->run();
            }
        }
    }
}

if (! function_exists('staff')) {
    /**
     * A ready-to-use staff user: verified email, active, MFA already enrolled
     * (so the required-MFA middleware lets them through), with the given role.
     *
     * @param  array<string, mixed>  $attributes
     */
    function staff(string $role, array $attributes = [], bool $mfa = true): User
    {
        if (Role::query()->count() === 0) {
            seedRoles();
        }

        $user = User::factory()->create(array_merge([
            'email_verified_at' => now(),
            'is_active' => true,
        ], $attributes));
        if ($mfa) {
            $user->forceFill(['app_authentication_secret' => 'JBSWY3DPEHPK3PXP'])->save();
        }
        $user->assignRole($role);

        return $user->fresh();
    }
}
