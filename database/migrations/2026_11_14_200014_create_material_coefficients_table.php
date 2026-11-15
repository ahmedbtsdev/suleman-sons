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
        Schema::create('material_coefficients', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('rate_version_id')->constrained('rate_versions')->cascadeOnDelete();
            $table->foreignId('construction_stage_id')->constrained('construction_stages');
            $table->foreignId('quality_tier_id')->nullable()->constrained('quality_tiers');
            $table->foreignId('material_id')->constrained('materials');
            $table->decimal('qty_per_sqft', 10, 4);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('material_coefficients');
    }
};
