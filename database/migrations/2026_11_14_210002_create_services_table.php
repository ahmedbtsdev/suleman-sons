<?php

declare(strict_types=1);

use App\Support\Database\DraftableColumns;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// BACKEND-PLAN 14.2 services (draftable) + service_stage pivot (after track B's construction_stages).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->string('number_label', 10);
            $table->json('name');
            $table->json('short_description');
            $table->json('scope_items');
            $table->json('body')->nullable();
            $table->string('enquiry_type', 80);
            $table->json('enquire_button_label')->nullable();
            $table->foreignId('media_asset_id')->nullable()->constrained('media_assets')->nullOnDelete();
            $table->json('media_alt_override')->nullable();
            $table->string('media_class', 40)->nullable();
            $table->foreignId('inset_media_asset_id')->nullable()->constrained('media_assets')->nullOnDelete();
            $table->json('inset_alt_override')->nullable();
            $table->string('drawing_key', 60)->nullable();
            $table->unsignedInteger('sort')->default(0)->index();
            DraftableColumns::add($table);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('service_stage', function (Blueprint $table): void {
            $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();
            $table->foreignId('construction_stage_id')->constrained('construction_stages')->cascadeOnDelete();
            $table->primary(['service_id', 'construction_stage_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_stage');
        Schema::dropIfExists('services');
    }
};
