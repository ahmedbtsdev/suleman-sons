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
        Schema::create('stage_material_weights', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('rate_version_id')->constrained('rate_versions')->cascadeOnDelete();
            $table->foreignId('construction_stage_id')->constrained('construction_stages')->restrictOnDelete();
            $table->foreignId('material_id')->constrained('materials')->restrictOnDelete();
            $table->decimal('weight', 5, 4);
            $table->unique(['rate_version_id', 'construction_stage_id', 'material_id'], 'stage_material_weights_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stage_material_weights');
    }
};
