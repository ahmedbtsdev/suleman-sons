<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Cms\ContentOverlay;
use App\Cms\HomeViewModel;
use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Services\Seo\JsonLdBuilder;
use App\Services\Seo\SeoResolver;
use Illuminate\Contracts\View\View;

/** GET /{slug}: legal and generic pages (published only; drafts 404). */
class PageController extends Controller
{
    public function show(string $slug): View
    {
        $page = Page::query()->published()->with('seoMeta')->where('slug', $slug)->where('template', '!=', 'home')->firstOrFail();
        $locale = app()->getLocale();
        $meta = SeoResolver::for($page, $locale);
        $contact = $page->template === 'contact';
        if ($contact && empty($meta['schema_type'])) {
            $meta['schema_type'] = 'ContactPage';
        }

        return view($contact ? 'site.contact' : 'site.page', [
            'page' => $page,
            'vm' => new HomeViewModel(ContentOverlay::none(), $locale),
            'meta' => $meta,
            'jsonLd' => JsonLdBuilder::genericPage($meta, $locale, $page->seoMeta?->breadcrumb_label ?: (string) $page->getTranslation('title', $locale)),
        ]);
    }
}
