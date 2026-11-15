<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Track G (M9): BACKEND-PLAN 14.4 quotation_items.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quotation_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('quotation_id')->constrained('quotations')->cascadeOnDelete();
            $table->unsignedInteger('sort')->default(0);
            $table->foreignId('construction_stage_id')->nullable()->constrained('construction_stages')->nullOnDelete();
            $table->string('description', 500);
            $table->string('unit', 30)->nullable();
            $table->decimal('qty', 12, 2)->default(1);
            $table->decimal('rate', 12, 2)->default(0);
            $table->unsignedBigInteger('amount_pkr')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quotation_items');
    }
};
