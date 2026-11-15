<?php

declare(strict_types=1);

use App\Http\Controllers\Site\HomeController;
use App\Http\Controllers\Site\PageController;
use App\Http\Controllers\Site\ProjectController;
use App\Http\Controllers\Site\ReviewController;
use App\Http\Controllers\Site\ServiceController;
use App\Http\Middleware\SetPublicLocale;
use App\Services\Seo\Hreflang;
use Illuminate\Support\Facades\Route;

/*
 * Track H (Phase 2), required from routes/web.php before the /{slug} catch-all.
 */

// 6.12 / 10.3: customer review form (noindex; robots.txt disallows /review/).
Route::get('/review/{token}', [ReviewController::class, 'show'])->where('token', '[A-Za-z0-9]{20,128}')->name('site.review.show');
Route::post('/review/{token}', [ReviewController::class, 'store'])->where('token', '[A-Za-z0-9]{20,128}')
    ->middleware('throttle:enquiry')->name('site.review.store');

// 10.7 hreflang plumbing: /{locale}/... for every supported locale except the default one. With
// APP_SUPPORTED_LOCALES=en (the default until real Urdu content exists) nothing is registered here.
foreach (Hreflang::prefixedLocales() as $locale) {
    Route::prefix($locale)->name($locale.'.')->middleware(SetPublicLocale::class.':'.$locale)->group(function (): void {
        Route::get('/', [HomeController::class, 'show'])->name('site.home');
        Route::get('/services/{slug}', [ServiceController::class, 'show'])->name('site.services.show');
        Route::get('/projects', [ProjectController::class, 'index'])->name('site.projects.index');
        Route::get('/projects/{slug}', [ProjectController::class, 'show'])->name('site.projects.show');
        Route::get('/{slug}', [PageController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('site.pages.show');
    });
}
