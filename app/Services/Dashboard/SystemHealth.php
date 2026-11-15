<?php

declare(strict_types=1);

namespace App\Services\Dashboard;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Backup\BackupDestination\Backup;
use Spatie\Backup\BackupDestination\BackupDestination;
use Throwable;

/**
 * System health figures (BACKEND-PLAN 11 SystemHealthWidget, 15.3–15.5): newest backup, failed jobs,
 * queue backlog and the scheduler heartbeat (`schedule:heartbeat` writes HEARTBEAT_KEY every minute).
 */
final class SystemHealth
{
    public const HEARTBEAT_KEY = 'scheduler:last_run';

    public const HEARTBEAT_STALE_MINUTES = 5;

    public static function backupDisk(): string
    {
        return (string) (config('backup.backup.destination.disks')[0] ?? 'backups');
    }

    public static function newestBackup(): ?Backup
    {
        try {
            return BackupDestination::create(self::backupDisk(), (string) config('backup.backup.name'))->newestBackup();
        } catch (Throwable) {
            return null;
        }
    }

    /** Whole hours since the newest backup, null when there is none. */
    public static function newestBackupAgeHours(): ?int
    {
        $backup = self::newestBackup();

        return $backup === null ? null : (int) floor($backup->date()->diffInMinutes(now(), true) / 60);
    }

    public static function failedJobs(): int
    {
        return Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : 0;
    }

    /** Jobs waiting in the database queue (all queues). */
    public static function queueBacklog(): int
    {
        return Schema::hasTable('jobs') ? DB::table('jobs')->whereNull('reserved_at')->count() : 0;
    }

    public static function lastHeartbeat(): ?CarbonImmutable
    {
        $value = Cache::get(self::HEARTBEAT_KEY);

        try {
            return is_string($value) || is_int($value) ? CarbonImmutable::parse(is_int($value) ? '@'.$value : $value)->setTimezone((string) config('app.timezone')) : null;
        } catch (Throwable) {
            return null;
        }
    }

    public static function heartbeatIsFresh(): bool
    {
        $last = self::lastHeartbeat();

        return $last !== null && $last->diffInMinutes(now(), true) <= self::HEARTBEAT_STALE_MINUTES;
    }

    public static function beat(): void
    {
        Cache::forever(self::HEARTBEAT_KEY, now()->toIso8601String());
    }
}
