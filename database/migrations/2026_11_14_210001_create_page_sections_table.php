<?php

declare(strict_types=1);

use App\Support\Database\DraftableColumns;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// BACKEND-PLAN 14.2 page_sections (draftable).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('page_sections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('page_id')->constrained('pages')->cascadeOnDelete();
            $table->string('key', 60);
            $table->string('type', 60);
            $table->string('anchor_id', 60);
            $table->json('sheet_label')->nullable();
            $table->json('content');
            $table->boolean('is_visible')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->string('nav_ground', 20)->nullable();
            DraftableColumns::add($table);
            $table->timestamps();
            $table->unique(['page_id', 'key']);
            $table->index(['page_id', 'sort']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_sections');
    }
};
