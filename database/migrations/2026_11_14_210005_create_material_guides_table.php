<?php

declare(strict_types=1);

use App\Support\Database\DraftableColumns;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// BACKEND-PLAN 14.2 material_guides (draftable).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('material_guides', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->string('kind', 20);
            $table->string('number_label', 5);
            $table->json('name');
            $table->json('summary');
            $table->json('body')->nullable();
            $table->string('visual_type', 10)->default('none');
            $table->foreignId('media_asset_id')->nullable()->constrained('media_assets')->nullOnDelete();
            $table->json('media_alt_override')->nullable();
            $table->string('media_class', 40)->nullable();
            $table->string('texture_key', 40)->nullable();
            $table->json('texture_aria_label')->nullable();
            $table->string('diagram_key', 60)->nullable();
            $table->json('comparison')->nullable();
            $table->unsignedInteger('sort')->default(0);
            DraftableColumns::add($table);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('material_guides');
    }
};
