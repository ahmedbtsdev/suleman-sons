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
        Schema::create('package_stage', function (Blueprint $table): void {
            $table->foreignId('project_package_id')->constrained('project_packages')->cascadeOnDelete();
            $table->foreignId('construction_stage_id')->constrained('construction_stages')->restrictOnDelete();
            $table->primary(['project_package_id', 'construction_stage_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('package_stage');
    }
};
