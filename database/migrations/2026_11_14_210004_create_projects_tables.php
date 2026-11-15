<?php

declare(strict_types=1);

use App\Support\Database\DraftableColumns;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// BACKEND-PLAN 14.2 project_categories, projects (draftable), project_media.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 40)->unique();
            $table->json('name');
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('projects', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 150)->unique();
            $table->json('title');
            $table->foreignId('project_category_id')->constrained('project_categories')->restrictOnDelete();
            $table->json('type_label');
            $table->json('scope')->nullable();
            $table->json('summary')->nullable();
            $table->json('body')->nullable();
            $table->string('city', 80)->nullable();
            $table->string('area_locality', 120)->nullable();
            $table->string('plot_size_text', 60)->nullable();
            $table->decimal('covered_area_sqft', 12, 2)->nullable();
            $table->unsignedTinyInteger('floors')->nullable();
            $table->string('work_status', 20)->nullable();
            $table->date('started_on')->nullable();
            $table->date('completed_on')->nullable();
            $table->boolean('is_sample')->default(false)->index();
            $table->boolean('is_featured')->default(false);
            $table->boolean('show_on_home')->default(true);
            $table->foreignId('cover_media_asset_id')->nullable()->constrained('media_assets')->nullOnDelete();
            $table->json('cover_alt_override')->nullable();
            $table->string('cover_class', 40)->nullable();
            $table->string('drawing_key', 60)->nullable();
            $table->string('overlay_key', 60)->nullable();
            $table->unsignedInteger('sort')->default(0)->index();
            DraftableColumns::add($table);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('project_media', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('media_asset_id')->constrained('media_assets')->restrictOnDelete();
            $table->string('role', 20);
            $table->json('caption')->nullable();
            $table->json('alt_override')->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
            $table->index(['project_id', 'sort']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_media');
        Schema::dropIfExists('projects');
        Schema::dropIfExists('project_categories');
    }
};
