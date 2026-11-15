<?php

declare(strict_types=1);

use App\Http\Controllers\Ops\StaticExportDownloadController;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Route;

// Track J (Phase 2, 13.6): ZIP download of the last static export, behind the panel auth. Required from routes/web.php.
$panel = Filament::getPanel('admin');

Route::middleware([...$panel->getMiddleware(), ...$panel->getAuthMiddleware()])
    ->get(config('ss.admin_path', 'admin').'/static-export/download', StaticExportDownloadController::class)
    ->name('ops.static-export.download');
