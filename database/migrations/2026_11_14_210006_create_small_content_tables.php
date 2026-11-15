<?php

declare(strict_types=1);

use App\Support\Database\DraftableColumns;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// BACKEND-PLAN 14.2: faqs, commitments, service_areas, team_members, assistant_questions, navigation_items (all draftable).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('faqs', function (Blueprint $table): void {
            $table->id();
            $table->string('number_label', 5);
            $table->json('question');
            $table->json('answer');
            $table->string('group', 30)->default('home')->index();
            $table->unsignedTinyInteger('column')->default(1);
            $table->boolean('show_on_home')->default(true);
            $table->unsignedInteger('sort')->default(0);
            DraftableColumns::add($table);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('commitments', function (Blueprint $table): void {
            $table->id();
            $table->json('title');
            $table->json('quote');
            $table->json('signature');
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('is_active')->default(true);
            DraftableColumns::add($table);
            $table->timestamps();
        });

        Schema::create('service_areas', function (Blueprint $table): void {
            $table->id();
            $table->string('city', 80);
            $table->string('region', 80)->nullable();
            // 14.2 names this column status, which clashes with the draftable status column (BUILD-NOTES-A).
            $table->string('area_status', 20);
            $table->json('note')->nullable();
            $table->unsignedInteger('sort')->default(0);
            DraftableColumns::add($table);
            $table->timestamps();
        });

        Schema::create('team_members', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->json('role_title');
            $table->json('bio')->nullable();
            $table->foreignId('photo_media_asset_id')->nullable()->constrained('media_assets')->nullOnDelete();
            $table->boolean('show_on_site')->default(false);
            $table->unsignedInteger('sort')->default(0);
            DraftableColumns::add($table);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('assistant_questions', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 30)->unique();
            $table->string('label', 60);
            $table->text('question_en');
            $table->text('question_ru')->nullable();
            $table->json('chips');
            $table->boolean('is_optional')->default(false);
            $table->json('skip_rule')->nullable();
            $table->string('input_mode', 20)->default('chips_text');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort')->default(0);
            DraftableColumns::add($table);
            $table->timestamps();
        });

        Schema::create('navigation_items', function (Blueprint $table): void {
            $table->id();
            $table->string('menu', 20)->index();
            $table->json('group_heading')->nullable();
            $table->foreignId('parent_id')->nullable()->constrained('navigation_items')->cascadeOnDelete();
            $table->json('label');
            $table->string('link_type', 20);
            $table->string('anchor', 80)->nullable();
            $table->foreignId('page_id')->nullable()->constrained('pages')->nullOnDelete();
            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
            $table->string('url', 500)->nullable();
            $table->boolean('opens_new_tab')->default(false);
            $table->boolean('is_button')->default(false);
            $table->boolean('has_mega')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort')->default(0);
            DraftableColumns::add($table);
            $table->timestamps();
            $table->index(['menu', 'sort']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('navigation_items');
        Schema::dropIfExists('assistant_questions');
        Schema::dropIfExists('team_members');
        Schema::dropIfExists('service_areas');
        Schema::dropIfExists('commitments');
        Schema::dropIfExists('faqs');
    }
};
