<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Track C (M8), not in 14.5: one counter row per year for the shared SS-L-YYYY-NNNNN sequence of
 * leads and submissions (8.5). Incremented under lockForUpdate (no AUTO_INCREMENT per year on MariaDB 10.4).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lead_reference_counters', function (Blueprint $table): void {
            $table->unsignedSmallInteger('year')->primary();
            $table->unsignedInteger('last_value')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_reference_counters');
    }
};
