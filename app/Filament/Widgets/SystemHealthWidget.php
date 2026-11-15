<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\UsesDashboardPeriod;
use App\Services\Dashboard\SystemHealth;
use App\Support\Permissions as P;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Carbon;

/**
 * BACKEND-PLAN 11 / 15.3–15.5: last backup (age, status) · failed jobs · queue backlog · scheduler
 * heartbeat (red when older than 5 minutes). Visible to staff who may open the Backups page.
 */
class SystemHealthWidget extends StatsOverviewWidget
{
    use UsesDashboardPeriod;

    protected static ?int $sort = 50;

    protected ?string $pollingInterval = null;

    public static function canView(): bool
    {
        return self::userCan(P::page('Backups'));
    }

    protected function getHeading(): ?string
    {
        return 'System health';
    }

    protected function getStats(): array
    {
        $d = $this->cached('health', function (): array {
            $backup = SystemHealth::newestBackup();
            $heartbeat = SystemHealth::lastHeartbeat();

            return [
                'backup_at' => $backup?->date()->toIso8601String(),
                'backup_age' => SystemHealth::newestBackupAgeHours(),
                'backup_size' => $backup?->sizeInBytes(),
                'failed' => SystemHealth::failedJobs(),
                'backlog' => SystemHealth::queueBacklog(),
                'heartbeat' => $heartbeat?->toIso8601String(),
                'fresh' => SystemHealth::heartbeatIsFresh(),
            ];
        });

        $backupOk = $d['backup_age'] !== null && $d['backup_age'] < 24;

        return [
            Stat::make('Last backup', $d['backup_age'] === null ? 'None yet' : $d['backup_age'].' h ago')
                ->description($d['backup_at'] === null ? 'Run one from System → Backups' : Carbon::parse($d['backup_at'])->format('d M Y H:i').' · '.number_format(((float) $d['backup_size']) / 1048576, 1).' MB')
                ->color($backupOk ? 'success' : 'danger'),
            Stat::make('Failed jobs', number_format($d['failed']))
                ->description('Pruned after 7 days')
                ->color($d['failed'] === 0 ? 'success' : 'danger'),
            Stat::make('Queue backlog', number_format($d['backlog']))
                ->description('Jobs waiting')
                ->color($d['backlog'] < 50 ? 'success' : 'warning'),
            Stat::make('Scheduler heartbeat', $d['heartbeat'] === null ? 'Never' : Carbon::parse($d['heartbeat'])->diffForHumans())
                ->description($d['fresh'] ? 'Running' : 'Stale: check the cron entry')
                ->color($d['fresh'] ? 'success' : 'danger'),
        ];
    }
}
