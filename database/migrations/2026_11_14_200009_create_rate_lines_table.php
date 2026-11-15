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
        Schema::create('rate_lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('rate_version_id')->constrained('rate_versions')->cascadeOnDelete();
            $table->foreignId('construction_stage_id')->constrained('construction_stages')->restrictOnDelete();
            $table->foreignId('quality_tier_id')->constrained('quality_tiers')->restrictOnDelete();
            $table->string('unit', 20);
            $table->decimal('rate_min', 12, 2)->nullable();
            $table->decimal('rate_max', 12, 2)->nullable();
            $table->string('notes', 255)->nullable();
            $table->timestamps();
            $table->unique(['rate_version_id', 'construction_stage_id', 'quality_tier_id'], 'rate_lines_version_stage_tier_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rate_lines');
    }
};
