<?php

declare(strict_types=1);

use App\Jobs\RebuildSitemap;
use Illuminate\Support\Facades\Schedule;

// Track D (M11, 10.5): nightly sitemap rebuild (also dispatched, debounced, on every publish).
Schedule::job(new RebuildSitemap)->dailyAt('04:30')->name('seo:rebuild-sitemap');

// Track H (M11-advanced, 10.4): purge stale 404 log rows (< 3 hits, not seen for 90 days).
Schedule::command('seo:purge-not-found')->dailyAt('04:40');
