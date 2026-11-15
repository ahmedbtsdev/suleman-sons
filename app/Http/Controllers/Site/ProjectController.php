<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Cms\ContentOverlay;
use App\Cms\HomeViewModel;
use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Services\Seo\JsonLdBuilder;
use App\Services\Seo\SeoResolver;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;

/** GET /projects and /projects/{slug} (10.3). Sample projects are served with noindex and no structured data. */
class ProjectController extends Controller
{
    public function index(): View
    {
        $projects = Project::query()->published()->with(['category', 'cover.media'])->ordered()->get();
        $locale = app()->getLocale();
        $meta = SeoResolver::for(null, $locale, [
            'title' => 'Projects',
            'path' => '/projects',
            // Only stock samples so far: keep the list out of the index too.
            'noindex' => $projects->every(fn (Project $p): bool => $p->is_sample),
        ]);

        return view('site.projects', [
            'projects' => $projects,
            'vm' => new HomeViewModel(ContentOverlay::none(), $locale),
            'meta' => $meta,
            'jsonLd' => JsonLdBuilder::genericPage($meta, $locale),
        ]);
    }

    public function show(string $slug): Response
    {
        $project = Project::query()->published()->with(['category', 'cover.media', 'gallery.asset.media', 'seoMeta'])->where('slug', $slug)->firstOrFail();
        $locale = app()->getLocale();

        $response = response()->view('site.project', [
            'project' => $project,
            'vm' => new HomeViewModel(ContentOverlay::none(), $locale),
            'meta' => SeoResolver::for($project, $locale),
            'jsonLd' => JsonLdBuilder::projectPage($project, $locale),
        ]);

        return $project->is_sample ? $response->header('X-Robots-Tag', 'noindex') : $response;
    }
}
