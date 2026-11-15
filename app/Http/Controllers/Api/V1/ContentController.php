<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Cms\Api\SitePayload;
use App\Cms\HomeViewModel;
use App\Http\Controllers\Api\V1\Concerns\ResolvesLocale;
use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\MaterialGuide;
use App\Models\Page;
use App\Models\Project;
use App\Models\Review;
use App\Models\Service;
use App\Services\Content\ContentVersion;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Public content endpoints (12.2): GET /site, /pages/{slug}, /services[/{slug}], /projects[/{slug}],
 * /guides[/{slug}], /faqs, /reviews. Published content only. Bodies are cached per endpoint, params,
 * locale and content version (12.3, 7-day TTL); HTTP caching (Cache-Control + ETag/304) and
 * X-Content-Version come from the api.cache / api.version middleware.
 */
class ContentController extends Controller
{
    use ResolvesLocale;

    public function site(Request $request): JsonResponse
    {
        return $this->cached($request, 'site', [], fn (string $locale): array => SitePayload::site($locale));
    }

    public function page(Request $request, string $slug): JsonResponse
    {
        return $this->cached($request, 'page', [$slug], function (string $locale) use ($slug): ?array {
            $page = Page::query()->published()->where('slug', $slug)->where('template', '!=', 'home')->first();

            return $page === null ? null : ['data' => SitePayload::page($page, $locale)];
        });
    }

    public function services(Request $request): JsonResponse
    {
        return $this->cached($request, 'services', [], fn (string $locale): array => ['data' => Service::query()->published()->ordered()->get()
            ->map(fn (Service $s): array => SitePayload::service($s, null, $locale))->values()->all()]);
    }

    public function service(Request $request, string $slug): JsonResponse
    {
        return $this->cached($request, 'service', [$slug], function (string $locale) use ($slug): ?array {
            $service = Service::query()->published()->where('slug', $slug)->first();

            return $service === null ? null : ['data' => SitePayload::service($service, null, $locale)];
        });
    }

    public function projects(Request $request): JsonResponse
    {
        $category = (string) $request->query('category', '');
        $page = max(1, (int) $request->query('page', 1));

        return $this->cached($request, 'projects', [$category, $page], function (string $locale) use ($category, $page): array {
            $paginator = Project::query()->published()->with(['category', 'cover.media'])
                ->when($category !== '', fn ($query) => $query->whereHas('category', fn ($c) => $c->where('key', $category)))
                ->ordered()->paginate(12, ['*'], 'page', $page);

            return [
                'data' => collect($paginator->items())->map(fn (Project $p): array => SitePayload::project($p, $locale))->values()->all(),
                'meta' => ['current_page' => $paginator->currentPage(), 'last_page' => $paginator->lastPage(), 'per_page' => $paginator->perPage(), 'total' => $paginator->total()],
            ];
        });
    }

    public function project(Request $request, string $slug): JsonResponse
    {
        return $this->cached($request, 'project', [$slug], function (string $locale) use ($slug): ?array {
            $project = Project::query()->published()->with(['category', 'cover.media', 'gallery.asset.media'])->where('slug', $slug)->first();

            return $project === null ? null : ['data' => SitePayload::project($project, $locale, true)];
        });
    }

    public function guides(Request $request): JsonResponse
    {
        return $this->cached($request, 'guides', [], fn (string $locale): array => ['data' => MaterialGuide::query()->published()->ordered()->get()
            ->map(fn (MaterialGuide $m): array => SitePayload::guide($m, $locale))->values()->all()]);
    }

    public function guide(Request $request, string $slug): JsonResponse
    {
        return $this->cached($request, 'guide', [$slug], function (string $locale) use ($slug): ?array {
            $guide = MaterialGuide::query()->published()->where('slug', $slug)->first();

            return $guide === null ? null : ['data' => SitePayload::guide($guide, $locale, true)];
        });
    }

    public function faqs(Request $request): JsonResponse
    {
        $group = (string) $request->query('group', '');

        return $this->cached($request, 'faqs', [$group], fn (string $locale): array => ['data' => Faq::query()->published()
            ->when($group !== '', fn ($query) => $query->where('group', $group))
            ->ordered()->get()->map(fn (Faq $f): array => SitePayload::faq($f, $locale) + ['column' => (int) $f->column])->values()->all()]);
    }

    /** M12 (track H): publishable reviews only (6.12 rule: approved + consent + verified + evidence). */
    public function reviews(Request $request): JsonResponse
    {
        return $this->cached($request, 'reviews', [], fn (string $locale): array => ['data' => HomeViewModel::publishableReviews()
            ->map(fn (Review $r): array => $r->toPublicArray($locale))->values()->all()]);
    }

    /**
     * @param  list<mixed>  $params
     * @param  Closure(string): (array<string, mixed>|null)  $build  null = not found
     */
    private function cached(Request $request, string $endpoint, array $params, Closure $build): JsonResponse
    {
        $locale = $this->locale($request);
        $key = 'api:v1:'.$endpoint.':'.md5(serialize($params)).':'.$locale.':v'.ContentVersion::current();
        // The encoded JSON is cached (not the array): the cache store refuses to unserialize objects such as
        // the stdClass that keeps "social": {} an object, which would change the body (and the ETag) on a hit.
        $json = Cache::remember($key, now()->addDays(7), function () use ($build, $locale): string {
            $data = $build($locale);

            return $data === null ? '' : json_encode($data, JSON_THROW_ON_ERROR);
        });

        if ($json === '') {
            return response()->json(['message' => 'Not found.'], 404);
        }

        return JsonResponse::fromJsonString($json);
    }
}
