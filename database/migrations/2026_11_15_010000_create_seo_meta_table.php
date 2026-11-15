<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Track D (M11): BACKEND-PLAN 14.3 seo_meta (polymorphic, one row per model per locale).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seo_meta', function (Blueprint $table): void {
            $table->id();
            $table->string('seoable_type', 120);
            $table->unsignedBigInteger('seoable_id');
            $table->string('locale', 5)->default('en');
            $table->string('meta_title', 255)->nullable();
            $table->string('meta_description', 500)->nullable();
            $table->string('og_title', 255)->nullable();
            $table->string('og_description', 500)->nullable();
            $table->foreignId('og_image_asset_id')->nullable()->constrained('media_assets')->nullOnDelete();
            $table->string('twitter_card', 30)->default('summary_large_image');
            $table->string('canonical_url', 500)->nullable();
            $table->boolean('robots_index')->default(true);
            $table->boolean('robots_follow')->default(true);
            $table->string('robots_extra', 120)->nullable();
            $table->string('schema_type', 60)->nullable();
            $table->json('schema_extra')->nullable();
            $table->string('focus_keyword', 120)->nullable();
            $table->string('breadcrumb_label', 120)->nullable();
            $table->boolean('sitemap_include')->default(true);
            $table->decimal('sitemap_priority', 2, 1)->default(0.5);
            $table->string('sitemap_changefreq', 10)->default('monthly');
            $table->unsignedTinyInteger('seo_score')->nullable();
            $table->json('seo_issues')->nullable();
            $table->dateTime('audited_at')->nullable();
            $table->timestamps();
            $table->unique(['seoable_type', 'seoable_id', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_meta');
    }
};
