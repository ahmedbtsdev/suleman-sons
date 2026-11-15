<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Models\Post;
use App\Support\HtmlSanitizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** GET /api/v1/posts and /api/v1/posts/{slug} (12.2, optional blog, track J). Published posts only. */
class PostController
{
    public function index(Request $request): JsonResponse
    {
        $locale = self::locale($request);
        $posts = Post::query()->published()->with(['category', 'cover.media'])
            ->when($request->filled('category'), fn ($q) => $q->whereHas('category', fn ($c) => $c->where('slug', (string) $request->query('category'))))
            ->latestFirst()->paginate(12);

        return response()->json([
            'data' => collect($posts->items())->map(fn (Post $p): array => self::post($p, $locale))->values()->all(),
            'meta' => ['current_page' => $posts->currentPage(), 'last_page' => $posts->lastPage(), 'total' => $posts->total()],
        ]);
    }

    public function show(Request $request, string $slug): JsonResponse
    {
        $post = Post::query()->published()->with(['category', 'cover.media'])->where('slug', $slug)->first();
        abort_if($post === null, 404);

        return response()->json(['data' => self::post($post, self::locale($request), true)]);
    }

    /** @return array<string, mixed> */
    private static function post(Post $p, string $locale, bool $detail = false): array
    {
        $cover = $p->cover;

        return [
            'slug' => $p->slug,
            'url' => url((string) $p->publicPath()),
            'title' => $p->getTranslation('title', $locale),
            'summary' => $p->getTranslation('summary', $locale) ?: null,
            'category' => $p->category !== null ? ['slug' => $p->category->slug, 'name' => $p->category->getTranslation('name', $locale)] : null,
            'author' => $p->author_name ?: null,
            'published_at' => $p->published_at?->toIso8601String(),
            'cover' => $cover !== null && $cover->url() !== '' ? ['url' => $cover->url(), 'alt' => $cover->altText($p->getTranslation('cover_alt_override', $locale) ?: null, $locale)] : null,
        ] + ($detail ? ['body_html' => HtmlSanitizer::clean((string) $p->getTranslation('body', $locale))] : []);
    }

    private static function locale(Request $request): string
    {
        $locale = (string) $request->query('locale', app()->getLocale());

        return in_array($locale, (array) config('app.supported_locales', ['en']), true) ? $locale : app()->getLocale();
    }
}
