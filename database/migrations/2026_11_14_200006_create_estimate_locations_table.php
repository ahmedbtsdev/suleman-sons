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
        Schema::create('estimate_locations', function (Blueprint $table): void {
            $table->id();
            $table->string('city', 80);
            $table->string('area', 120)->nullable();
            $table->json('label');
            $table->decimal('multiplier', 6, 4)->nullable(); // null = on request (7.5 step 4)
            $table->unsignedBigInteger('travel_min_pkr')->nullable();
            $table->unsignedBigInteger('travel_max_pkr')->nullable();
            $table->boolean('is_serviceable')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('estimate_locations');
    }
};
