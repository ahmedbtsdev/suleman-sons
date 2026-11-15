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
        Schema::create('marla_standards', function (Blueprint $table): void {
            $table->id();
            $table->decimal('sqft_per_marla', 8, 2)->unique();
            $table->json('label');
            $table->boolean('is_default')->default(false);
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marla_standards');
    }
};
