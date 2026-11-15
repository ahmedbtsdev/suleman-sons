<?php

declare(strict_types=1);

use App\Http\Controllers\Site\PostController;
use Illuminate\Support\Facades\Route;

// Track J (Phase 2, optional M12 blog, 10.3 / 13.7). Required from routes/web.php before the /{slug} catch-all.
// /blog answers 404 while no post is published.
Route::get('/blog', [PostController::class, 'index'])->name('site.blog.index');
Route::get('/blog/{slug}', [PostController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('site.blog.show');
Route::get('/preview-post/{id}', [PostController::class, 'preview'])->middleware('signed')->whereNumber('id')->name('site.blog.preview');
