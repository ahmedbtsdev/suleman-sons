<?php

declare(strict_types=1);

namespace App\Console\Commands\Leads;

use App\Models\Estimate;
use App\Models\Lead;
use App\Models\Tag;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** 16.3: deletes everything DemoDataSeeder created (leads tagged "demo", with their estimates and follow-ups). */
class PurgeDemoData extends Command
{
    protected $signature = 'demo:purge {--force : Do not ask for confirmation}';

    protected $description = 'Delete the demo leads (tag "demo") and everything attached to them.';

    public function handle(): int
    {
        $tag = Tag::query()->where('slug', 'demo')->first();
        if ($tag === null) {
            $this->info('No demo data found.');

            return self::SUCCESS;
        }

        $ids = DB::table('lead_tag')->where('tag_id', $tag->getKey())->pluck('lead_id');
        if (! $this->option('force') && ! $this->confirm("Delete {$ids->count()} demo lead(s) permanently?", true)) {
            return self::FAILURE;
        }

        DB::transaction(function () use ($ids, $tag): void {
            Estimate::query()->whereIn('lead_id', $ids)->delete();
            Lead::withTrashed()->whereIn('id', $ids)->get()->each(function (Lead $lead): void {
                $lead->clearMediaCollection(Lead::DRAWINGS);
                $lead->forceDelete();
            });
            $tag->delete();
        });

        $this->info("Deleted {$ids->count()} demo lead(s).");

        return self::SUCCESS;
    }
}
