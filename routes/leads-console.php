<?php

declare(strict_types=1);

use App\Settings\NotificationSettings;
use Illuminate\Support\Facades\Schedule;

// Track C (M6 integration + M8) scheduler entries (15.5, timezone Asia/Karachi). Required from routes/console.php.

Schedule::command('leads:send-followup-reminders')->everyFifteenMinutes()->withoutOverlapping();

Schedule::command('leads:daily-digest')
    ->dailyAt((function (): string {
        try {
            $time = (string) app(NotificationSettings::class)->daily_digest_time;
        } catch (Throwable) {
            $time = '08:30';
        }

        return preg_match('/^\d{2}:\d{2}$/', $time) ? $time : '08:30';
    })())
    ->withoutOverlapping();

Schedule::command('estimates:rollup-daily')->dailyAt('04:50')->withoutOverlapping();
Schedule::command('estimates:prune-orphans')->dailyAt('05:00')->withoutOverlapping();
Schedule::command('leads:prune-spam')->dailyAt('05:10')->withoutOverlapping();
