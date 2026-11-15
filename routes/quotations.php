<?php

declare(strict_types=1);

use App\Http\Controllers\Leads\DocumentPdfController;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Route;

// Track G (M9): authorised estimate / quotation PDF downloads (7.10). Required from routes/web.php.
$panel = Filament::getPanel('admin');

Route::middleware([...$panel->getMiddleware(), ...$panel->getAuthMiddleware()])
    ->prefix((string) config('ss.admin_path', 'admin'))
    ->group(function (): void {
        Route::get('estimate-pdf/{estimate}', [DocumentPdfController::class, 'estimate'])->whereNumber('estimate')->name('estimates.pdf');
        Route::get('quotation-pdf/{quotation}', [DocumentPdfController::class, 'quotation'])->whereNumber('quotation')->name('quotations.pdf');
    });
