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
        Schema::create('quality_tiers', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 30)->unique();
            $table->json('name');
            $table->json('description')->nullable();
            $table->string('price_mode', 10)->default('auto');
            $table->json('swatches')->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quality_tiers');
    }
};
