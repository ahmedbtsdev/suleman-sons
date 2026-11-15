<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\ContentRevision;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** content:prune-revisions (6.2), daily: keep the last 50 revisions per record. */
class PruneContentRevisions extends Command
{
    protected $signature = 'content:prune-revisions {--keep=50}';

    protected $description = 'Keep only the most recent revisions of every content record';

    public function handle(): int
    {
        $keep = max(1, (int) $this->option('keep'));
        $deleted = 0;

        $groups = DB::table('content_revisions')
            ->select('revisionable_type', 'revisionable_id', DB::raw('COUNT(*) as n'))
            ->groupBy('revisionable_type', 'revisionable_id')
            ->having('n', '>', $keep)
            ->get();

        foreach ($groups as $g) {
            $cutoff = ContentRevision::query()
                ->where('revisionable_type', $g->revisionable_type)
                ->where('revisionable_id', $g->revisionable_id)
                ->orderByDesc('version')
                ->skip($keep)->take(1)->value('version');

            $deleted += ContentRevision::query()
                ->where('revisionable_type', $g->revisionable_type)
                ->where('revisionable_id', $g->revisionable_id)
                ->where('version', '<=', $cutoff)
                ->delete();
        }

        $this->info("Deleted {$deleted} old revision(s).");

        return self::SUCCESS;
    }
}
