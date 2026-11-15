<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// BACKEND-PLAN 14.1: users columns for the CMS (invitations, MFA, audit).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('name', 120)->change();
            $table->string('email', 191)->change();
            $table->string('password')->nullable()->change();
            $table->string('phone', 20)->nullable()->after('email');
            $table->boolean('is_active')->default(true)->index()->after('email_verified_at');
            $table->boolean('accepts_leads')->default(false)->after('is_active');
            $table->string('avatar_path')->nullable()->after('accepts_leads');
            $table->text('app_authentication_secret')->nullable()->after('avatar_path');
            $table->text('app_authentication_recovery_codes')->nullable()->after('app_authentication_secret');
            $table->boolean('has_email_authentication')->default(false)->after('app_authentication_recovery_codes');
            $table->dateTime('last_login_at')->nullable()->after('has_email_authentication');
            $table->char('last_login_ip_hash', 64)->nullable()->after('last_login_at');
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropSoftDeletes();
            $table->dropColumn([
                'phone', 'is_active', 'accepts_leads', 'avatar_path', 'app_authentication_secret',
                'app_authentication_recovery_codes', 'has_email_authentication', 'last_login_at', 'last_login_ip_hash',
            ]);
        });
    }
};
