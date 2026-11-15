<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Content (6.2, 15.5). Timezone Asia/Karachi (config/app.php).
Schedule::command('content:publish-scheduled')->everyMinute()->withoutOverlapping();
Schedule::command('content:prune-revisions')->dailyAt('05:20'); // 15.5 (was 03:10)

require __DIR__.'/leads-console.php'; // Track C: leads + estimator schedule.
require __DIR__.'/ops-console.php'; // Track E: heartbeat, queue on shared hosting, backups, pruning.
require __DIR__.'/seo-console.php'; // Track D: nightly sitemap rebuild (10.5).
require __DIR__.'/quotations-console.php'; // Track G (M9): quotations:expire 00:15.
require __DIR__.'/track-j-console.php'; // Track J (Phase 2): nightly static export 03:45, leads:anonymize-old monthly.
