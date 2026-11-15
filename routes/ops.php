<?php

declare(strict_types=1);

use App\Http\Controllers\Ops\BackupDownloadController;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Route;

// Track E (M14): backup download (15.4), behind the panel auth. Required from routes/web.php.
$panel = Filament::getPanel('admin');

Route::middleware([...$panel->getMiddleware(), ...$panel->getAuthMiddleware()])
    ->get(config('ss.admin_path', 'admin').'/backups/download/{disk}/{file}', BackupDownloadController::class)
    ->where('file', '[A-Za-z0-9_.-]+\.zip')
    ->where('disk', '[A-Za-z0-9_-]+')
    ->name('ops.backups.download');
