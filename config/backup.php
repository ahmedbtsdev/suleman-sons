<?php

declare(strict_types=1);

use Spatie\Backup\Notifications\Notifiable;
use Spatie\Backup\Notifications\Notifications\BackupHasFailedNotification;
use Spatie\Backup\Notifications\Notifications\BackupWasSuccessfulNotification;
use Spatie\Backup\Notifications\Notifications\CleanupHasFailedNotification;
use Spatie\Backup\Notifications\Notifications\CleanupWasSuccessfulNotification;
use Spatie\Backup\Notifications\Notifications\HealthyBackupWasFoundNotification;
use Spatie\Backup\Notifications\Notifications\UnhealthyBackupWasFoundNotification;
use Spatie\Backup\Tasks\Cleanup\Strategies\DefaultStrategy;
use Spatie\Backup\Tasks\Monitor\HealthChecks\MaximumAgeInDays;
use Spatie\Backup\Tasks\Monitor\HealthChecks\MaximumStorageInMegabytes;

/*
 * BACKEND-PLAN 15.4. Database `mysql` + storage/app/public and storage/app/private (never the backups or
 * the static export). Destination: BACKUP_DISK (default `backups` = storage/app/backups), plus `s3` when
 * an S3 bucket is configured. mysqldump path: config/database.php mysql.dump (DB_DUMP_BINARY_PATH).
 * Restoring is manual by design (docs/RUNBOOK.md).
 */
$disks = array_values(array_unique(array_filter([
    env('BACKUP_DISK', 'backups'),
    filled(env('AWS_BUCKET')) && filled(env('AWS_ACCESS_KEY_ID')) ? 's3' : null,
])));

// No BACKUP_NOTIFY_EMAIL: no backup mail (failures still reach the log and the System health widget).
$notify = filled(env('BACKUP_NOTIFY_EMAIL')) ? ['mail'] : [];

return [

    'backup' => [
        'name' => 'sulaimansons',

        'source' => [
            'files' => [
                'include' => [
                    storage_path('app'.DIRECTORY_SEPARATOR.'public'),
                    storage_path('app'.DIRECTORY_SEPARATOR.'private'),
                ],
                'exclude' => [
                    storage_path('app'.DIRECTORY_SEPARATOR.'backups'),
                    storage_path('app'.DIRECTORY_SEPARATOR.'static'),
                    storage_path('app'.DIRECTORY_SEPARATOR.'backup-temp'),
                    storage_path('app'.DIRECTORY_SEPARATOR.'private'.DIRECTORY_SEPARATOR.'livewire-tmp'),
                ],
                'follow_links' => false,
                'ignore_unreadable_directories' => false,
                'relative_path' => storage_path('app'),
            ],

            'databases' => [
                'mysql',
            ],
        ],

        'database_dump_compressor' => null,
        'database_dump_file_timestamp_format' => null,
        'database_dump_filename_base' => 'database',
        'database_dump_file_extension' => '',

        'destination' => [
            'compression_method' => ZipArchive::CM_DEFAULT,
            'compression_level' => 9,
            'filename_prefix' => '',
            'disks' => $disks,
            'continue_on_failure' => false,
        ],

        'temporary_directory' => storage_path('app'.DIRECTORY_SEPARATOR.'backup-temp'),

        // Optional archive password (BACKUP_ARCHIVE_PASSWORD); AES-256 when set.
        'password' => env('BACKUP_ARCHIVE_PASSWORD') ?: null,
        'encryption' => 'default',

        'verify_backup' => false,
        'tries' => 1,
        'retry_delay' => 0,
    ],

    'notifications' => [
        'notifications' => [
            BackupHasFailedNotification::class => $notify,
            UnhealthyBackupWasFoundNotification::class => $notify,
            CleanupHasFailedNotification::class => $notify,
            BackupWasSuccessfulNotification::class => [],
            HealthyBackupWasFoundNotification::class => [],
            CleanupWasSuccessfulNotification::class => [],
        ],

        'notifiable' => Notifiable::class,

        'mail' => [
            // The package validates this address even when mail is off, hence the inert fallback.
            'to' => env('BACKUP_NOTIFY_EMAIL') ?: 'backups@example.invalid',
            'from' => [
                'address' => env('MAIL_FROM_ADDRESS', 'hello@example.com'),
                'name' => env('MAIL_FROM_NAME', 'Suleman Sons CMS'),
            ],
        ],

        'slack' => ['webhook_url' => '', 'channel' => null, 'username' => null, 'icon' => null],
        'discord' => ['webhook_url' => '', 'username' => '', 'avatar_url' => ''],
        'webhook' => ['url' => ''],
    ],

    'log_channel' => null,

    // Unhealthy when the newest backup is older than 1 day or the backups use more than 5 GB.
    'monitor_backups' => [
        [
            'name' => 'sulaimansons',
            'disks' => $disks,
            'health_checks' => [
                MaximumAgeInDays::class => 1,
                MaximumStorageInMegabytes::class => 5000,
            ],
        ],
    ],

    // Keep all for 7 days, dailies for 30 days, weeklies for 8 weeks, monthlies for 6 months.
    'cleanup' => [
        'strategy' => DefaultStrategy::class,
        'default_strategy' => [
            'keep_all_backups_for_days' => 7,
            'keep_daily_backups_for_days' => 30,
            'keep_weekly_backups_for_weeks' => 8,
            'keep_monthly_backups_for_months' => 6,
            'keep_yearly_backups_for_years' => 0,
            'delete_oldest_backups_when_using_more_megabytes_than' => 5000,
        ],
        'tries' => 1,
        'retry_delay' => 0,
    ],

];
