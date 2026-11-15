<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Dashboard\SystemHealth;
use Illuminate\Console\Command;

/** schedule:heartbeat (15.5), every minute: writes the cache key the System health widget checks. */
class ScheduleHeartbeat extends Command
{
    protected $signature = 'schedule:heartbeat';

    protected $description = 'Record that the scheduler ran (cache key scheduler:last_run)';

    public function handle(): int
    {
        SystemHealth::beat();

        return self::SUCCESS;
    }
}
