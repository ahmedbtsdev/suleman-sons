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
        Schema::create('material_prices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('material_id')->constrained('materials')->cascadeOnDelete();
            $table->foreignId('estimate_location_id')->nullable()->constrained('estimate_locations')->nullOnDelete();
            $table->decimal('price', 12, 2);
            $table->date('effective_on');
            $table->string('source_note', 255)->nullable();
            $table->boolean('is_placeholder')->default(false);
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['material_id', 'effective_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('material_prices');
    }
};
