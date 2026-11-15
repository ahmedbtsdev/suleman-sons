<?php

declare(strict_types=1);

use App\Support\Database\DraftableColumns;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// BACKEND-PLAN 14.2 pages (draftable).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pages', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->json('title');
            $table->string('template', 20);
            $table->json('body')->nullable();
            $table->boolean('is_system')->default(false);
            $table->unsignedInteger('sort')->default(0);
            DraftableColumns::add($table);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pages');
    }
};
