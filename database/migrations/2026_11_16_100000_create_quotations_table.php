<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Track G (M9): BACKEND-PLAN 14.4 quotations (formal, staff-made; 7.10).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quotations', function (Blueprint $table): void {
            $table->id();
            $table->string('reference', 30)->unique();
            $table->foreignId('lead_id')->constrained('leads')->cascadeOnDelete();
            $table->foreignId('estimate_id')->nullable()->constrained('estimates')->nullOnDelete();
            $table->string('status', 15)->default('draft')->index();
            $table->char('currency', 3)->default('PKR');
            $table->unsignedBigInteger('subtotal_pkr')->default(0);
            $table->unsignedBigInteger('discount_pkr')->default(0);
            $table->decimal('tax_pct', 5, 2)->default(0);
            $table->unsignedBigInteger('tax_pkr')->default(0);
            $table->unsignedBigInteger('total_pkr')->default(0);
            $table->date('valid_until')->nullable();
            $table->text('intro_text')->nullable();
            $table->text('terms_text')->nullable();
            $table->text('internal_notes')->nullable();
            $table->string('pdf_path', 255)->nullable();
            $table->dateTime('sent_at')->nullable();
            $table->dateTime('accepted_at')->nullable();
            $table->dateTime('rejected_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quotations');
    }
};
