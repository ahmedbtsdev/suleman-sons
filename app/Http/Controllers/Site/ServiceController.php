<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Cms\ContentOverlay;
use App\Cms\HomeViewModel;
use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Service;
use App\Services\Seo\JsonLdBuilder;
use App\Services\Seo\SeoResolver;
use Illuminate\Contracts\View\View;

/** GET /services/{slug} (10.3, Phase-1 simple template). */
class ServiceController extends Controller
{
    public function show(string $slug): View
    {
        $service = Service::query()->published()->with('seoMeta')->where('slug', $slug)->firstOrFail();
        $related = Project::query()->published()->where('show_on_home', true)->ordered()->limit(3)->get();
        $locale = app()->getLocale();

        return view('site.service', [
            'service' => $service,
            'related' => $related,
            'vm' => new HomeViewModel(ContentOverlay::none(), $locale),
            'meta' => SeoResolver::for($service, $locale),
            'jsonLd' => JsonLdBuilder::servicePage($service, $locale),
        ]);
    }
}
