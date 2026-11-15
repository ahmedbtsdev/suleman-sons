<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Cms\DraftableRegistry;
use App\Enums\ContentStatus;
use Illuminate\Console\Command;

/** content:publish-scheduled (6.2), every minute: publishes drafts and pending edits whose publish_at has passed. */
class PublishScheduledContent extends Command
{
    protected $signature = 'content:publish-scheduled';

    protected $description = 'Publish scheduled content whose publish_at has passed';

    public function handle(): int
    {
        $count = 0;

        foreach (DraftableRegistry::all() as $class) {
            $class::query()
                ->whereNotNull('publish_at')
                ->where('publish_at', '<=', now())
                ->where('status', '!=', ContentStatus::Archived->value)
                ->each(function ($record) use (&$count): void {
                    $record->publish(null, 'scheduled_published', 'Scheduled publish');
                    $count++;
                });
        }

        $this->info("Published {$count} scheduled item(s).");

        return self::SUCCESS;
    }
}
