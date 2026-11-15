<?php

declare(strict_types=1);

use App\Support\Database\DraftableColumns;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// BACKEND-PLAN 14.2 journey_chapters + process_steps (draftable; optional link to construction_stages).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('journey_chapters', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 40)->unique();
            $table->json('nav_label');
            $table->json('label');
            $table->json('title');
            $table->json('body');
            $table->foreignId('media_asset_id')->nullable()->constrained('media_assets')->nullOnDelete();
            $table->json('media_alt_override')->nullable();
            $table->foreignId('construction_stage_id')->nullable()->constrained('construction_stages')->nullOnDelete();
            $table->json('extras')->nullable();
            $table->unsignedInteger('sort')->default(0);
            DraftableColumns::add($table);
            $table->timestamps();
        });

        Schema::create('process_steps', function (Blueprint $table): void {
            $table->id();
            $table->string('number_label', 5);
            $table->json('name');
            $table->json('text');
            $table->foreignId('construction_stage_id')->nullable()->constrained('construction_stages')->nullOnDelete();
            $table->unsignedInteger('sort')->default(0);
            DraftableColumns::add($table);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('process_steps');
        Schema::dropIfExists('journey_chapters');
    }
};
