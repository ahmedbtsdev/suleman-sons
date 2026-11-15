<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\CallbackController;
use App\Http\Controllers\Api\V1\ContentController;
use App\Http\Controllers\Api\V1\EnquiryController;
use App\Http\Controllers\Api\V1\EstimatorController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\PostController;
use App\Http\Controllers\Api\V1\ReviewSubmissionController;
use App\Http\Controllers\Api\V1\TrackController;
use Illuminate\Support\Facades\Route;

/*
 * Public API v1 (section 12). Every response carries X-Content-Version (api.version).
 * Content endpoints sit in the "content" group: they answer 503 while maintenance mode is on (9.5).
 * Lead capture (enquiries, callbacks) and tracking stay outside it, so leads are never lost.
 * GET /site and the other content endpoints (track A) belong in the content group too, with
 * ->middleware(['throttle:api-read', 'api.cache:300']).
 */
Route::prefix('v1')->name('api.v1.')->middleware(['api.json', 'api.version'])->group(function (): void {
    Route::get('health', HealthController::class)->middleware('throttle:api-read')->name('health');

    // Content endpoints (maintenance → 503).
    Route::middleware('api.maintenance')->group(function (): void {
        Route::get('estimator/config', [EstimatorController::class, 'config'])
            ->middleware(['throttle:api-read', 'api.cache:300'])
            ->name('estimator.config');
        Route::post('estimator/calculate', [EstimatorController::class, 'calculate'])
            ->middleware('throttle:calculate')
            ->name('estimator.calculate');
    });

    // Lead capture: always on (9.5).
    Route::post('enquiries', [EnquiryController::class, 'store'])->middleware('throttle:enquiry')->name('enquiries.store');
    Route::post('callbacks', [CallbackController::class, 'store'])->middleware('throttle:enquiry')->name('callbacks.store');
    Route::post('track', [TrackController::class, 'store'])->middleware('throttle:track')->name('track');
});

/*
 * Track D (M7): public content endpoints (12.2). Same v1 prefix and middleware as above, in the content
 * (maintenance → 503) group, with the api-read limiter and HTTP caching (5 min + SWR 1 day, ETag/304).
 */
Route::prefix('v1')->name('api.v1.')
    ->middleware(['api.json', 'api.version', 'api.maintenance', 'throttle:api-read', 'api.cache:300'])
    ->controller(ContentController::class)
    ->group(function (): void {
        Route::get('site', 'site')->name('site');
        Route::get('pages/{slug}', 'page')->name('pages.show');
        Route::get('services', 'services')->name('services.index');
        Route::get('services/{slug}', 'service')->name('services.show');
        Route::get('projects', 'projects')->name('projects.index');
        Route::get('projects/{slug}', 'project')->name('projects.show');
        Route::get('guides', 'guides')->name('guides.index');
        Route::get('guides/{slug}', 'guide')->name('guides.show');
        Route::get('faqs', 'faqs')->name('faqs.index');
        Route::get('reviews', 'reviews')->name('reviews.index');
    });

/*
 * Track H (M12, 6.12): customer review submission from a review-request link. Like lead capture it
 * stays on during maintenance; same limiter as the enquiry form.
 */
Route::prefix('v1')->name('api.v1.')->middleware(['api.json', 'api.version', 'throttle:enquiry'])->group(function (): void {
    Route::post('reviews/{token}', [ReviewSubmissionController::class, 'store'])
        ->where('token', '[A-Za-z0-9]{20,128}')->name('reviews.store');
});

/*
 * Track J (Phase 2, optional blog): GET /posts and /posts/{slug} (12.2). Content group (maintenance → 503),
 * api-read limiter and HTTP caching, like the other content endpoints.
 */
Route::prefix('v1')->name('api.v1.')
    ->middleware(['api.json', 'api.version', 'api.maintenance', 'throttle:api-read', 'api.cache:300'])
    ->group(function (): void {
        Route::get('posts', [PostController::class, 'index'])->name('posts.index');
        Route::get('posts/{slug}', [PostController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('posts.show');
    });
