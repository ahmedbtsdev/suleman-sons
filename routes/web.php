<?php

declare(strict_types=1);

use App\Filament\Pages\Auth\AcceptInvitation;
use App\Http\Controllers\Site\HomeController;
use App\Http\Controllers\Site\PageController;
use App\Http\Controllers\Site\PreviewController;
use App\Http\Controllers\Site\ProjectController;
use App\Http\Controllers\Site\SeoFilesController;
use App\Http\Controllers\Site\ServiceController;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Route;

// Staff invitation acceptance (5.4): outside the auth middleware, inside the panel context.
Route::middleware(Filament::getPanel('admin')->getMiddleware())
    ->get(config('ss.admin_path', 'admin').'/invitation/{token}', AcceptInvitation::class)
    ->name('invitation.accept');

require __DIR__.'/leads.php'; // Track C (M8): lead attachment downloads.
require __DIR__.'/ops.php'; // Track E (M14): backup downloads.
require __DIR__.'/quotations.php'; // Track G (M9): estimate / quotation PDF downloads.
require __DIR__.'/static-export.php'; // Track J (Phase 2): static export ZIP download (13.6).

// Public site (13.7).
Route::get('/', [HomeController::class, 'show'])->name('site.home');
Route::get('/preview/{model}/{id}', [PreviewController::class, 'show'])
    ->middleware('signed')
    ->whereNumber('id')
    ->name('preview.show');
Route::get('/services/{slug}', [ServiceController::class, 'show'])->name('site.services.show');
Route::get('/projects', [ProjectController::class, 'index'])->name('site.projects.index');
Route::get('/projects/{slug}', [ProjectController::class, 'show'])->name('site.projects.show');

// Track D (M11): robots.txt, sitemap.xml, Search Console file verification (10.5, 10.6, 10.8).
Route::get('/robots.txt', [SeoFilesController::class, 'robots'])->name('site.robots');
Route::get('/sitemap.xml', [SeoFilesController::class, 'sitemap'])->name('site.sitemap');
Route::get('/google{token}.html', [SeoFilesController::class, 'googleVerification'])->where('token', '[A-Za-z0-9_-]+')->name('site.google-verification');

require __DIR__.'/site-phase2.php'; // Track H (Phase 2): /review/{token}, hreflang locale prefixes (10.7).
require __DIR__.'/blog.php'; // Track J (Phase 2): optional blog /blog, /blog/{slug}, signed post preview.

// Legal / generic pages: last route.
Route::get('/{slug}', [PageController::class, 'show'])
    ->where('slug', '^(?!admin|api|livewire|filament|storage|site|up$)[a-z0-9-]+$')
    ->name('site.pages.show');
