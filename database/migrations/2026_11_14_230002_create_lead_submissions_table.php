<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Track C (M8): BACKEND-PLAN 14.5 lead_submissions (raw payload per API submission, survives merges).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lead_submissions', function (Blueprint $table): void {
            $table->id();
            $table->string('reference', 30)->unique();
            $table->foreignId('lead_id')->constrained('leads')->cascadeOnDelete();
            $table->string('form', 20);
            $table->json('payload');
            $table->json('assistant_answers')->nullable();
            $table->foreignId('estimate_id')->nullable()->constrained('estimates')->nullOnDelete();
            $table->boolean('honeypot_tripped')->default(false);
            $table->boolean('too_fast')->default(false);
            $table->boolean('captcha_passed')->nullable();
            $table->char('ip_hash', 64)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->json('utm')->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_submissions');
    }
};
