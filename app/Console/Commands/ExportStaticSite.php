<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\StaticExport\StaticSiteExporter;
use Illuminate\Console\Command;
use Throwable;

/** 13.6 / M14: writes a working static copy of the public site (see StaticSiteExporter). */
class ExportStaticSite extends Command
{
    protected $signature = 'site:export
        {--out= : Output folder (default config ss.static_export.path = storage/app/static-export)}
        {--base-url= : Public URL of the static copy (canonical, sitemap; default STATIC_EXPORT_BASE_URL or PUBLIC_SITE_URL)}
        {--api-base= : API the static page calls (default STATIC_EXPORT_API_BASE or APP_URL/api/v1)}
        {--no-hydrate : Do not load ss-hydrate.js in the copy}
        {--zip : Also write the ZIP (config ss.static_export.zip_path)}';

    protected $description = 'Export the public site (home, legal pages, blog) as static HTML with its assets.';

    public function handle(StaticSiteExporter $exporter): int
    {
        try {
            $report = $exporter->export(
                $this->option('out') ?: null,
                $this->option('base-url') ?: null,
                $this->option('api-base') ?: null,
                $this->option('no-hydrate') ? false : null,
                (bool) $this->option('zip'),
            );
        } catch (Throwable $e) {
            $this->error('Static export failed: '.$e->getMessage());
            report($e);

            return self::FAILURE;
        }

        activity('system')->withProperties(array_diff_key($report, ['missing_media' => 1]))->log('Static site exported');

        $this->info("Static site written to {$report['path']} ({$report['files']} files, {$report['media']} media files).");
        $this->line('Pages: '.implode(', ', $report['pages']));
        $this->line("Base URL: {$report['base_url']} · API: {$report['api_base']} · hydrate: ".($report['hydrate'] ? 'on' : 'off')." · content v{$report['content_version']}");
        if ($report['zip'] !== null) {
            $this->line("ZIP: {$report['zip']}");
        }
        foreach ($report['missing_media'] as $missing) {
            $this->warn("Media file missing on disk, linked to the live app instead: {$missing}");
        }
        foreach ($report['warnings'] as $warning) {
            $this->warn($warning);
        }

        return self::SUCCESS;
    }
}
