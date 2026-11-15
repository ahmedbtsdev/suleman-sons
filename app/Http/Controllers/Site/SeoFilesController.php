<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\Seo\SitemapBuilder;
use App\Settings\SeoSettings;
use Illuminate\Http\Response;

/**
 * GET /robots.txt (10.6), GET /sitemap.xml (10.5) and GET /google{token}.html (10.8, Search Console
 * "HTML file" verification). There is no physical public/robots.txt, so the route always answers.
 */
class SeoFilesController extends Controller
{
    public const DISALLOW_ALL = "User-agent: *\nDisallow: /\n";

    public function robots(SeoSettings $seo): Response
    {
        $body = $seo->allow_indexing
            ? str_replace('{sitemap_url}', url('/sitemap.xml'), rtrim($seo->robots_txt))."\n"
            : self::DISALLOW_ALL;

        return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8', 'Cache-Control' => 'public, max-age=3600']);
    }

    public function sitemap(SitemapBuilder $builder): Response
    {
        $path = SitemapBuilder::path();
        if (! is_file($path)) {
            $builder->write();
        }

        return response((string) file_get_contents($path), 200, ['Content-Type' => 'application/xml; charset=UTF-8', 'Cache-Control' => 'public, max-age=3600']);
    }

    public function googleVerification(SeoSettings $seo, string $token): Response
    {
        $configured = (string) $seo->google_site_verification;
        // The settings field holds either the meta-tag token or the file name token ("google1234abcd").
        $fileToken = preg_replace('/^google|\.html$/', '', $configured);

        abort_unless($configured !== '' && hash_equals((string) $fileToken, $token), 404);

        return response('google-site-verification: google'.$token.'.html', 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }
}
