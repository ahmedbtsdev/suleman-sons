<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Track B (M6). construction_stages is "draftable" (BACKEND-PLAN 6.2 / 14.2).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('construction_stages', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 40)->unique();
            $table->json('name');
            $table->json('short_name')->nullable();
            $table->json('summary')->nullable();
            $table->json('description')->nullable();
            $table->json('scope_items')->nullable();
            $table->json('excludes_items')->nullable();
            $table->string('color_token', 40)->nullable();
            $table->boolean('is_priced')->default(true);
            $table->boolean('applies_storey_factor')->default(true);
            $table->string('default_rate_unit', 20)->default('sqft_covered');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort')->default(0);

            // Draftable columns (6.2).
            $table->string('status', 20)->default('draft')->index();
            $table->dateTime('published_at')->nullable();
            $table->dateTime('publish_at')->nullable()->index();
            $table->json('pending_changes')->nullable();
            $table->foreignId('pending_changes_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('pending_changes_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('construction_stages');
    }
};
