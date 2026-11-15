<?php

declare(strict_types=1);

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/** "Run backup now" (15.4): runs backup:run on the queue (the request never waits for the dump). */
class RunBackupJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 1800;

    public function __construct(public ?int $requestedBy = null) {}

    public function handle(): void
    {
        $exit = Artisan::call('backup:run');

        if ($exit !== 0) {
            Log::error('Queued backup failed', ['output' => Artisan::output(), 'user_id' => $this->requestedBy]);

            throw new RuntimeException('backup:run exited with code '.$exit);
        }
    }
}
