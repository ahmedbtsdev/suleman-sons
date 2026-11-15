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
        Schema::create('addon_rates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('rate_version_id')->constrained('rate_versions')->cascadeOnDelete();
            $table->foreignId('addon_id')->constrained('addons')->restrictOnDelete();
            $table->foreignId('quality_tier_id')->nullable()->constrained('quality_tiers')->restrictOnDelete();
            $table->string('pricing_type', 30);
            $table->decimal('rate_min', 12, 2)->nullable();
            $table->decimal('rate_max', 12, 2)->nullable();
            $table->boolean('applies_location')->default(true);
            $table->json('included_in_packages')->nullable();
            $table->string('notes', 255)->nullable();
            $table->timestamps();
            // NULL tiers are distinct on MySQL/MariaDB; RateVersionService also enforces uniqueness for null tiers.
            $table->unique(['rate_version_id', 'addon_id', 'quality_tier_id'], 'addon_rates_version_addon_tier_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('addon_rates');
    }
};
