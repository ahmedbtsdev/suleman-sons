<?php

declare(strict_types=1);

use App\Console\Commands\AnonymizeOldLeads;
use Illuminate\Support\Facades\Schedule;

// Track J (Phase 2) scheduler entries (15.5, timezone Asia/Karachi). Required from routes/console.php.

// 13.6: nightly warm-standby static copy (only when STATIC_EXPORT_NIGHTLY=true).
Schedule::command('site:export --zip')
    ->dailyAt('03:45')
    ->withoutOverlapping()
    ->when(fn (): bool => (bool) config('ss.static_export.nightly'));

// 8.9: anonymize lost/spam leads older than the retention period (only when a retention period is set).
Schedule::command('leads:anonymize-old')
    ->monthlyOn(1, '05:30')
    ->withoutOverlapping()
    ->when(fn (): bool => AnonymizeOldLeads::retentionMonths() !== null);
