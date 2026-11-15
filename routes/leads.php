<?php

declare(strict_types=1);

use App\Http\Controllers\Leads\LeadAttachmentController;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Route;

// Track C (M8): authorised download of private lead attachments (8.4). Required from routes/web.php.
$panel = Filament::getPanel('admin');

Route::middleware([...$panel->getMiddleware(), ...$panel->getAuthMiddleware()])
    ->get(config('ss.admin_path', 'admin').'/lead-attachments/{lead}/{media}', [LeadAttachmentController::class, 'download'])
    ->whereNumber(['lead', 'media'])
    ->name('leads.attachments.download');
