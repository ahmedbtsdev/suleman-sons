<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Seo\NotFoundLogger;
use Illuminate\Console\Command;

/** 10.4: purges 404 log rows with fewer than 3 hits that were not seen for 90 days (scheduled daily). */
class PurgeNotFoundLogs extends Command
{
    protected $signature = 'seo:purge-not-found';

    protected $description = 'Delete 404 log entries with fewer than 3 hits that were last seen more than 90 days ago';

    public function handle(): int
    {
        $this->info('Deleted '.NotFoundLogger::purge().' stale 404 log entries.');

        return self::SUCCESS;
    }
}
