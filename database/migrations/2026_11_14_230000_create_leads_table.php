<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Track C (M8): BACKEND-PLAN 14.5 leads. estimates already exists (M6), so latest_estimate_id gets its FK here.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table): void {
            $table->id();
            $table->string('reference', 30)->unique();
            $table->string('name', 120);
            $table->string('phone', 30);
            $table->string('phone_e164', 16)->index();
            $table->string('email', 191)->nullable()->index();
            $table->string('city_location', 255);
            $table->string('project_type', 80)->index();
            $table->string('plot_size_text', 120)->nullable();
            $table->string('floors_text', 60)->nullable();
            $table->string('construction_type', 60)->nullable();
            $table->string('budget_text', 120)->nullable();
            $table->string('start_timeframe', 60)->nullable();
            $table->string('preferred_contact_time', 60)->nullable();
            $table->text('details')->nullable();
            $table->string('status', 20)->default('new')->index();
            $table->string('lost_reason', 30)->nullable();
            $table->string('lost_reason_text', 255)->nullable();
            $table->string('priority', 10)->default('normal');
            $table->string('source', 20)->index();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('assigned_at')->nullable();
            $table->dateTime('first_contacted_at')->nullable();
            $table->dateTime('site_visit_at')->nullable();
            $table->dateTime('quoted_at')->nullable();
            $table->dateTime('closed_at')->nullable();
            $table->unsignedBigInteger('won_value_pkr')->nullable();
            $table->foreignId('latest_estimate_id')->nullable()->constrained('estimates')->nullOnDelete();
            $table->foreignId('previous_lead_id')->nullable()->constrained('leads')->nullOnDelete();
            $table->foreignId('merged_into_id')->nullable()->constrained('leads')->nullOnDelete();
            $table->unsignedInteger('submissions_count')->default(1);
            $table->dateTime('last_submission_at')->nullable();
            $table->string('utm_source', 120)->nullable();
            $table->string('utm_medium', 120)->nullable();
            $table->string('utm_campaign', 120)->nullable();
            $table->string('utm_term', 120)->nullable();
            $table->string('utm_content', 120)->nullable();
            $table->string('gclid', 255)->nullable();
            $table->string('fbclid', 255)->nullable();
            $table->string('referrer', 500)->nullable();
            $table->string('landing_page', 500)->nullable();
            $table->string('locale', 5)->default('en');
            $table->boolean('is_spam')->default(false)->index();
            $table->unsignedTinyInteger('spam_score')->default(0);
            $table->boolean('captcha_unverified')->default(false);
            $table->char('ip_hash', 64)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index('created_at');
            $table->index(['status', 'assigned_to']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
