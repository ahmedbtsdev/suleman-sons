<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Jobs\RunBackupJob;
use App\Models\User;
use App\Support\Permissions as P;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Spatie\Backup\BackupDestination\BackupDestination;
use Throwable;
use UnitEnum;

/**
 * System → Backups (15.4): lists the backups of every destination disk, "Run backup now" (run_backup,
 * queued) and "Download" (download_backup, super_admin, streamed and logged). No restore button: the
 * restore procedure is manual by design (docs/RUNBOOK.md).
 */
class Backups extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static string|UnitEnum|null $navigationGroup = 'System';

    protected static ?int $navigationSort = 90;

    protected static ?string $title = 'Backups';

    protected string $view = 'filament.pages.backups';

    public static function canAccess(): bool
    {
        return Auth::user()?->can(P::page('Backups')) ?? false;
    }

    public static function canDownload(): bool
    {
        return Auth::user()?->can('download_backup') ?? false;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('runBackup')
                ->label('Run backup now')
                ->icon(Heroicon::OutlinedPlay)
                ->requiresConfirmation()
                ->modalDescription('The backup runs on the queue (database dump + uploaded files). It appears here when it is done.')
                ->authorize(fn (): bool => Auth::user()?->can('run_backup') ?? false)
                ->action(function (): void {
                    $user = Auth::user();
                    RunBackupJob::dispatch($user instanceof User ? (int) $user->getKey() : null);
                    activity('system')->causedBy($user)->log('Backup requested');
                    Notification::make()->success()->title('Backup queued')->body('Refresh this page in a few minutes.')->send();
                }),
        ];
    }

    /**
     * @return list<array{disk: string, file: string, date: string, age: string, size: string, url: string|null}>
     */
    public function backups(): array
    {
        $rows = [];

        foreach ((array) config('backup.backup.destination.disks') as $disk) {
            try {
                $backups = BackupDestination::create((string) $disk, (string) config('backup.backup.name'))->backups();
            } catch (Throwable) {
                continue;
            }

            foreach ($backups as $backup) {
                $file = basename($backup->path());
                $rows[] = [
                    'disk' => (string) $disk,
                    'file' => $file,
                    'date' => $backup->date()->timezone((string) config('app.timezone'))->format('d M Y H:i'),
                    'age' => $backup->date()->diffForHumans(),
                    'size' => number_format($backup->sizeInBytes() / 1048576, 2).' MB',
                    'url' => self::canDownload() ? route('ops.backups.download', ['disk' => $disk, 'file' => $file]) : null,
                ];
            }
        }

        return $rows;
    }
}
