<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

/** BACKEND-PLAN 16.3 step 2: the first super admin from SEED_SUPER_ADMIN_* (never overwrites an existing password). */
class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = (string) config('ss.seed.super_admin_email');

        if ($email === '') {
            throw new RuntimeException('SEED_SUPER_ADMIN_EMAIL is empty. Set it in .env (ask the owner for the address) and run the seeder again.');
        }

        $user = User::withTrashed()->where('email', $email)->first();

        if ($user === null) {
            $password = (string) config('ss.seed.super_admin_password');
            $generated = $password === '';

            if ($generated) {
                $password = self::randomPassword();
            }

            $user = User::create([
                'name' => (string) config('ss.seed.super_admin_name', 'Super Admin'),
                'email' => $email,
                'password' => $password,
                'is_active' => true,
                'email_verified_at' => now(),
            ]);

            if ($generated && $this->command !== null) {
                $this->command->warn('Super admin created: '.$email);
                $this->command->warn('Generated password (shown once, store it safely): '.$password);
            }
        } elseif ($user->trashed()) {
            $user->restore();
        }

        if (! $user->hasRole(UserRole::SuperAdmin->value)) {
            $user->assignRole(UserRole::SuperAdmin->value);
        }
    }

    /** Random password that satisfies the 5.3 policy (upper, lower, digit, symbol, >= 12). */
    public static function randomPassword(): string
    {
        return str_shuffle(Str::password(14, symbols: false).'Aa7#');
    }
}
