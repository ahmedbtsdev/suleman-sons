<?php

declare(strict_types=1);

namespace App\Support\Database;

use Illuminate\Database\Schema\Blueprint;

/** The "draftable" columns of BACKEND-PLAN 14 (used by HasDraftsAndRevisions, 6.2). */
final class DraftableColumns
{
    public static function add(Blueprint $table): void
    {
        $table->string('status', 20)->default('draft')->index();
        $table->dateTime('published_at')->nullable();
        $table->dateTime('publish_at')->nullable()->index();
        $table->json('pending_changes')->nullable();
        $table->foreignId('pending_changes_by')->nullable()->constrained('users')->nullOnDelete();
        $table->dateTime('pending_changes_at')->nullable();
    }
}
