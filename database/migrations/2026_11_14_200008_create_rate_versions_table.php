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
        Schema::create('rate_versions', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('code', 30)->unique();
            $table->string('status', 10)->default('draft')->index();
            $table->date('effective_from')->index();
            $table->date('effective_to')->nullable();
            $table->boolean('is_verified')->default(false);
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('verified_at')->nullable();
            $table->string('verification_note', 500)->nullable();
            $table->boolean('is_placeholder')->default(false);
            $table->char('currency', 3)->default('PKR');
            $table->decimal('contingency_pct', 5, 2)->default(0);
            $table->boolean('tax_enabled')->default(false);
            $table->decimal('tax_pct', 5, 2)->default(0);
            $table->string('tax_label', 60)->nullable();
            $table->unsignedInteger('rounding_step_pkr')->default(50000);
            $table->unsignedInteger('per_sqft_rounding')->default(10);
            $table->decimal('min_spread_pct', 5, 2)->default('5.00');
            $table->json('storey_factors');
            $table->decimal('mumty_factor', 4, 2)->default('1.00');
            $table->boolean('material_indexing_enabled')->default(false);
            $table->decimal('index_cap', 4, 2)->default('0.25');
            $table->json('material_baseline')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('activated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('activated_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rate_versions');
    }
};
