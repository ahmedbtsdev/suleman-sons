<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Track H (M11-advanced): BACKEND-PLAN 14.3 not_found_logs (one row per normalized path, deduplicated by path_hash).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('not_found_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('path', 500);
            $table->char('path_hash', 64)->unique();
            $table->unsignedInteger('hits')->default(1);
            $table->dateTime('first_seen_at');
            $table->dateTime('last_seen_at')->index();
            $table->string('last_referrer', 500)->nullable();
            $table->string('last_user_agent', 255)->nullable();
            $table->boolean('is_ignored')->default(false);
            $table->foreignId('redirect_id')->nullable()->constrained('redirects')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('not_found_logs');
    }
};
