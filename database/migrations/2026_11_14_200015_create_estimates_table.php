<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Track B (M6): estimator schema, BACKEND-PLAN 14.4.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('estimates', function (Blueprint $table): void {
            $table->id();
            $table->char('token', 36)->unique();
            $table->string('reference', 30)->unique();
            // The FK to leads is added in M8 (the leads table does not exist yet). Nullable and indexed.
            $table->unsignedBigInteger('lead_id')->nullable()->index();
            $table->foreignId('rate_version_id')->nullable()->constrained('rate_versions')->nullOnDelete();
            $table->string('source', 15)->index();
            $table->foreignId('project_package_id')->nullable()->constrained('project_packages')->nullOnDelete();
            $table->foreignId('quality_tier_id')->nullable()->constrained('quality_tiers')->nullOnDelete();
            $table->foreignId('estimate_location_id')->nullable()->constrained('estimate_locations')->nullOnDelete();
            $table->string('plot_mode', 20);
            $table->decimal('marla_count', 8, 2)->nullable();
            $table->decimal('sqft_per_marla', 8, 2)->nullable();
            $table->decimal('length_ft', 8, 2)->nullable();
            $table->decimal('width_ft', 8, 2)->nullable();
            $table->decimal('plot_area_sqft', 12, 2);
            $table->unsignedTinyInteger('floors');
            $table->unsignedTinyInteger('existing_floors')->nullable();
            $table->decimal('covered_per_floor_sqft', 12, 2);
            $table->decimal('mumty_sqft', 12, 2)->default(0);
            $table->decimal('basement_sqft', 12, 2)->default(0);
            $table->decimal('total_covered_sqft', 12, 2);
            $table->decimal('new_covered_sqft', 12, 2);
            $table->decimal('footprint_sqft', 12, 2);
            $table->json('rooms');
            $table->string('roof_type', 30)->nullable();
            $table->json('addons');
            $table->string('other_requirement', 255)->nullable();
            $table->string('quality_note', 500)->nullable();
            $table->boolean('priced');
            $table->boolean('partial')->default(false);
            $table->string('unpriced_reason', 60)->nullable();
            $table->boolean('prices_visible');
            $table->unsignedBigInteger('internal_total_min_pkr')->nullable();
            $table->unsignedBigInteger('internal_total_max_pkr')->nullable();
            $table->unsignedInteger('internal_per_sqft_min')->nullable();
            $table->unsignedInteger('internal_per_sqft_max')->nullable();
            $table->json('breakdown');
            $table->json('input');
            $table->string('engine_version', 10);
            $table->string('pdf_path', 255)->nullable();
            $table->dateTime('emailed_at')->nullable();
            $table->char('ip_hash', 64)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->json('utm')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('estimates');
    }
};
