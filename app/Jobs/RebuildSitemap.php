<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Services\Seo\SitemapBuilder;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * 10.5: rewrites sitemap.xml. Dispatched (60 s delay, unique, so bursts of publishes debounce into one
 * run) whenever public content or SEO meta changes, and nightly from the scheduler.
 */
class RebuildSitemap implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $uniqueFor = 120;

    public static function debounced(): void
    {
        self::dispatch()->delay(now()->addSeconds(60));
    }

    public function handle(SitemapBuilder $builder): void
    {
        $count = $builder->write();
        Log::info('Sitemap rebuilt', ['urls' => $count]);
    }
}
