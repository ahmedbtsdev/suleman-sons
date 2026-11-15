<?php

declare(strict_types=1);

namespace App\Console\Commands\Leads;

use App\Enums\LeadStatus;
use App\Models\Lead;
use Illuminate\Console\Command;

/** 8.8 step 6: spam leads (and their submissions and attachments) are deleted after 30 days. */
class PruneSpamLeads extends Command
{
    protected $signature = 'leads:prune-spam {--days=30}';

    protected $description = 'Permanently delete spam leads older than N days.';

    public function handle(): int
    {
        $cutoff = now()->subDays(max(1, (int) $this->option('days')));
        $count = 0;

        Lead::withTrashed()
            ->where('status', LeadStatus::Spam->value)
            ->where('created_at', '<', $cutoff)
            ->chunkById(100, function ($leads) use (&$count): void {
                foreach ($leads as $lead) {
                    /** @var Lead $lead */
                    $lead->clearMediaCollection(Lead::DRAWINGS);
                    $lead->forceDelete();
                    $count++;
                }
            });

        $this->info("Pruned {$count} spam lead(s).");

        return self::SUCCESS;
    }
}
