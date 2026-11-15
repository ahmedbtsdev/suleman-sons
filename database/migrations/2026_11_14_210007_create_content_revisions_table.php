<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// BACKEND-PLAN 14.2 content_revisions.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_revisions', function (Blueprint $table): void {
            $table->id();
            $table->string('revisionable_type', 120);
            $table->unsignedBigInteger('revisionable_id');
            $table->unsignedInteger('version');
            $table->string('event', 20);
            $table->json('data');
            $table->string('note', 255)->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->index(['revisionable_type', 'revisionable_id', 'version'], 'content_revisions_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_revisions');
    }
};
