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
        Schema::create('estimate_daily_stats', function (Blueprint $table): void {
            $table->id();
            $table->date('stat_date')->index();
            $table->foreignId('project_package_id')->nullable()->constrained('project_packages')->nullOnDelete();
            $table->foreignId('quality_tier_id')->nullable()->constrained('quality_tiers')->nullOnDelete();
            $table->unsignedInteger('estimates_count')->default(0);
            $table->unsignedInteger('linked_count')->default(0);
            $table->unsignedInteger('priced_count')->default(0);
            $table->decimal('sum_total_covered_sqft', 16, 2)->default(0);
            $table->decimal('sum_plot_area_sqft', 16, 2)->default(0);
            $table->unsignedBigInteger('sum_internal_min_pkr')->default(0);
            $table->unsignedBigInteger('sum_internal_max_pkr')->default(0);
            $table->timestamps();
            // NULLs are distinct on MySQL/MariaDB: the roll-up looks rows up first rather than relying on this key.
            $table->unique(['stat_date', 'project_package_id', 'quality_tier_id'], 'estimate_daily_stats_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('estimate_daily_stats');
    }
};
