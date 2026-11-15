<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Models\Post;
use Illuminate\Support\Collection;

/**
 * 10.2 structured data for the optional blog (track J): `/blog` = base + Blog (with its posts) + breadcrumbs;
 * `/blog/{slug}` = base + BlogPosting + breadcrumbs. The author is the company (#org) unless a real person is
 * named on the post. Unset properties are omitted (JsonLdBuilder::clean).
 */
final class BlogJsonLd
{
    /**
     * @param  array<string, mixed>  $meta  SeoResolver::for() output
     * @param  Collection<int, Post>  $posts
     * @return array<string, mixed>
     */
    public static function index(array $meta, Collection $posts, string $locale = 'en'): array
    {
        $home = SeoResolver::absolute('/');
        $url = (string) $meta['canonical'];

        return self::document([...JsonLdBuilder::base($locale), [
            '@type' => 'Blog',
            '@id' => $url.'#blog',
            'url' => $url,
            'name' => $meta['title'],
            'inLanguage' => $locale,
            'isPartOf' => ['@id' => $home.'#website'],
            'publisher' => ['@id' => $home.'#org'],
            'blogPost' => $posts->map(fn (Post $p): array => [
                '@type' => 'BlogPosting',
                'headline' => (string) $p->getTranslation('title', $locale),
                'url' => SeoResolver::absolute((string) $p->publicPath()),
                'datePublished' => $p->published_at?->toIso8601String(),
            ])->values()->all(),
        ], self::breadcrumbs([['Home', $home], ['Blog', $url]])]);
    }

    /**
     * @param  array<string, mixed>  $meta  SeoResolver::for($post) output
     * @return array<string, mixed>
     */
    public static function post(Post $post, array $meta, string $locale = 'en'): array
    {
        $home = SeoResolver::absolute('/');
        $blog = SeoResolver::absolute('/blog');
        $url = (string) $meta['canonical'];
        $title = (string) $post->getTranslation('title', $locale);
        $author = filled($post->author_name) ? ['@type' => 'Person', 'name' => $post->author_name] : ['@id' => $home.'#org'];
        $cover = $post->cover;

        return self::document([...JsonLdBuilder::base($locale), array_merge([
            '@type' => ($meta['schema_type'] ?? null) ?: 'BlogPosting',
            '@id' => $url.'#article',
            'headline' => mb_substr($title, 0, 110),
            'description' => $meta['description'] ?? null,
            'url' => $url,
            'mainEntityOfPage' => $url,
            'inLanguage' => $locale,
            'datePublished' => $post->published_at?->toIso8601String(),
            'dateModified' => ($post->updated_at ?? $post->published_at)?->toIso8601String(),
            'image' => $cover !== null && $cover->url() !== '' ? url($cover->url()) : null,
            'articleSection' => $post->category !== null ? (string) $post->category->getTranslation('name', $locale) : null,
            'author' => $author,
            'publisher' => ['@id' => $home.'#org'],
            'isPartOf' => ['@id' => $blog.'#blog'],
        ], (array) ($meta['schema_extra'] ?? [])), self::breadcrumbs([['Home', $home], ['Blog', $blog], [(string) ($post->seoMeta?->breadcrumb_label ?: $title), $url]])]);
    }

    /**
     * @param  list<array{0: string, 1: string}>  $items
     * @return array<string, mixed>
     */
    private static function breadcrumbs(array $items): array
    {
        return [
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(fn (array $item, int $i): array => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $item[0], 'item' => $item[1]], $items, array_keys($items)),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $graph
     * @return array<string, mixed>
     */
    private static function document(array $graph): array
    {
        return ['@context' => 'https://schema.org', '@graph' => array_values(array_map(fn (array $node): array => JsonLdBuilder::clean($node), $graph))];
    }
}
