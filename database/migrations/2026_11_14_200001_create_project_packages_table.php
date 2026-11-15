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
        Schema::create('project_packages', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 40)->unique();
            $table->json('name');
            $table->string('enquiry_type', 80);
            $table->string('construction_type_label', 60)->nullable();
            $table->string('price_mode', 10)->default('auto');
            $table->decimal('rate_multiplier', 6, 4)->nullable()->default('1.0000');
            $table->boolean('excludes_foundation')->default(false);
            $table->string('finishing_display', 30);
            $table->string('grey_display', 30)->default('included');
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_packages');
    }
};
