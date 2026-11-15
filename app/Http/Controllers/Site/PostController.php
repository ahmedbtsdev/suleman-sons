<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Cms\ContentOverlay;
use App\Cms\HomeViewModel;
use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\User;
use App\Services\Seo\BlogJsonLd;
use App\Services\Seo\SeoResolver;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Optional blog (M12, 10.3, track J): GET /blog, GET /blog/{slug} (published only) and the signed post
 * preview. `/blog` answers 404 while no post is published, so the blog does not exist publicly until then.
 */
class PostController extends Controller
{
    public function index(Request $request): Response
    {
        return response()->view('site.blog.index', self::indexData($request->filled('category') ? (string) $request->query('category') : null));
    }

    public function show(string $slug): Response
    {
        $post = Post::query()->published()->with(['category', 'cover.media', 'seoMeta'])->where('slug', $slug)->firstOrFail();

        return response()->view('site.blog.show', self::showData($post));
    }

    /** 6.2 preview: the post page with its pending changes, noindex, signed for 30 min. */
    public function preview(Request $request, int $id): Response
    {
        $user = User::query()->find((int) $request->query('user'));
        abort_if($user === null || ! $user->is_active, 403);

        $post = Post::query()->with(['category', 'cover.media', 'seoMeta'])->findOrFail($id);
        abort_unless($user->can('view', $post), 403);

        $preview = $post->withPendingChanges();
        $preview->published_at ??= now();

        return response()->view('site.blog.show', self::showData($preview) + ['preview' => true])
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', 'no-store');
    }

    /** @return array<string, mixed> */
    public static function indexData(?string $categorySlug = null): array
    {
        $locale = app()->getLocale();
        $category = $categorySlug !== null ? PostCategory::query()->where('slug', $categorySlug)->first() : null;
        abort_if($categorySlug !== null && $category === null, 404);

        $posts = Post::query()->published()->with(['category', 'cover.media'])
            ->when($category !== null, fn ($q) => $q->where('post_category_id', $category?->id))
            ->latestFirst()->get();
        abort_if($posts->isEmpty(), 404);

        $meta = SeoResolver::for(null, $locale, [
            'title' => $category !== null ? (string) $category->getTranslation('name', $locale) : 'Blog',
            'description' => $category !== null ? ($category->getTranslation('description', $locale) ?: null) : null,
            'path' => '/blog',
        ]);

        return [
            'posts' => $posts,
            'category' => $category,
            'categories' => PostCategory::query()->whereHas('posts', fn ($q) => $q->published())->ordered()->get(),
            'vm' => new HomeViewModel(ContentOverlay::none(), $locale),
            'meta' => $meta,
            'jsonLd' => BlogJsonLd::index($meta, $posts, $locale),
        ];
    }

    /** @return array<string, mixed> */
    public static function showData(Post $post): array
    {
        $locale = app()->getLocale();
        $meta = SeoResolver::for($post, $locale);

        return [
            'post' => $post,
            'vm' => new HomeViewModel(ContentOverlay::none(), $locale),
            'meta' => $meta,
            'jsonLd' => BlogJsonLd::post($post, $meta, $locale),
        ];
    }
}
