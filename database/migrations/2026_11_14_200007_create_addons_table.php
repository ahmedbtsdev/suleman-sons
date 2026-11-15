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
        Schema::create('addons', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 40)->unique();
            $table->json('name');
            $table->json('description')->nullable();
            $table->string('input_type', 20);
            $table->string('step', 30);
            $table->string('unit_label', 30)->nullable();
            $table->string('maps_to_extra', 80)->nullable();
            $table->boolean('requires_finishing')->default(false);
            $table->json('supersedes')->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('addons');
    }
};
