<?php

declare(strict_types=1);

namespace App\Http\Controllers\Ops;

use Illuminate\Http\Request;
use Spatie\Backup\BackupDestination\BackupDestination;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** download_backup (15.4): super_admin only, streamed, logged to activity('export'). */
class BackupDownloadController
{
    public function __invoke(Request $request, string $disk, string $file): StreamedResponse
    {
        abort_unless($request->user()?->can('download_backup'), 403);
        abort_unless(in_array($disk, (array) config('backup.backup.destination.disks'), true), 404);

        $backup = BackupDestination::create($disk, (string) config('backup.backup.name'))
            ->backups()
            ->first(fn ($b): bool => basename($b->path()) === $file);

        abort_if($backup === null, 404);

        activity('export')
            ->causedBy($request->user())
            ->withProperties(['disk' => $disk, 'file' => $file, 'bytes' => (int) $backup->sizeInBytes()])
            ->log('Backup downloaded');

        return response()->streamDownload(function () use ($backup): void {
            $stream = $backup->stream();
            fpassthru($stream);
            fclose($stream);
        }, $file, ['Content-Type' => 'application/zip']);
    }
}
