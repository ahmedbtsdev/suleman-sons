<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schedule;

// Track E (M14): operations entries of the 15.5 scheduler (timezone Asia/Karachi). Required from routes/console.php.
// The sitemap rebuild is scheduled by track D (routes/seo-console.php, job seo:rebuild-sitemap).

Schedule::command('schedule:heartbeat')->everyMinute();

// Shared hosting has no queue daemon: the scheduler drains the queue every minute (15.3).
Schedule::command('queue:work --queue=mail,default,pdf,media,exports --stop-when-empty --max-time=55 --tries=3 --backoff=30')
    ->everyMinute()
    ->withoutOverlapping()
    ->when(fn (): bool => (bool) config('ss.schedule_runs_queue'));

// Backups (15.4).
Schedule::command('backup:clean')->dailyAt('01:30')->withoutOverlapping();
Schedule::command('backup:run')->dailyAt('02:00')->withoutOverlapping();
Schedule::command('backup:monitor')->dailyAt('06:00');

Schedule::command('activitylog:clean')->dailyAt('04:30');
Schedule::command('model:prune')->daily();
Schedule::command('queue:prune-failed --hours=168')->daily();
Schedule::command('queue:prune-batches')->daily();
