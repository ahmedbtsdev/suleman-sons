<?php

declare(strict_types=1);

use App\Filament\Resources\Posts\Pages\CreatePost;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Models\NavigationItem;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Redirect;
use App\Services\Seo\SitemapBuilder;
use App\Services\StaticExport\StaticExportPages;
use App\Settings\SeoSettings;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

/*
 * Track J (Phase 2): optional blog of M12 (posts + categories on the 6.2 drafts mechanism, /blog,
 * /blog/{slug}, seo_meta, BlogPosting JSON-LD, sitemap, admin). The blog starts empty and stays hidden.
 */

beforeEach(function (): void {
    seedSite();
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

function blogPost(array $attributes = [], bool $publish = true): Post
{
    $post = Post::query()->create($attributes + [
        'title' => 'Choosing bricks for a 5 marla house',
        'summary' => 'What to look for when the bricks for your red structure arrive on site.',
        'body' => '<p>Check the size and colour.</p><script>alert(1)</script>',
    ]);

    if ($publish) {
        $post->publish();
    }

    return $post->fresh();
}

it('starts empty: no posts, /blog is 404 and no blog link or sitemap entry exists', function (): void {
    NavigationItem::query()->create(['menu' => 'footer', 'group_heading' => 'Guides', 'label' => 'Blog', 'link_type' => 'url', 'url' => '/blog', 'is_active' => true, 'sort' => 99])->publish();

    expect(Post::query()->count())->toBe(0)->and(PostCategory::query()->count())->toBe(0);
    $this->get('/blog')->assertNotFound();
    $this->get('/api/v1/posts')->assertOk()->assertJsonPath('data', []);

    $home = $this->get('/')->assertOk()->getContent();
    expect($home)->not->toContain('href="/blog"')->not->toContain('/blog"');

    expect(app(SitemapBuilder::class)->build()->render())->not->toContain('/blog')
        ->and(StaticExportPages::extra())->toBe([]);

    // A draft does not make the blog appear.
    blogPost(publish: false);
    $this->get('/blog')->assertNotFound();
    expect($this->get('/')->getContent())->not->toContain('/blog"');
});

it('publishes a post at /blog/{slug} with seo meta, BlogPosting JSON-LD and the sitemap entry', function (): void {
    app(SeoSettings::class)->fill(['allow_indexing' => true])->save();
    $category = PostCategory::query()->create(['name' => 'Materials']);
    $draft = blogPost(['post_category_id' => $category->id], publish: false);
    $this->get('/blog/'.$draft->slug)->assertNotFound();

    $draft->publish();
    $post = $draft->fresh();

    expect($post->slug)->toBe('choosing-bricks-for-a-5-marla-house')
        ->and($post->t('body'))->not->toContain('<script'); // 15.1 sanitizer on save

    $list = $this->get('/blog')->assertOk()->getContent();
    expect($list)->toContain($post->t('title'))->toContain('href="'.url('/blog/'.$post->slug).'"')->toContain('"@type":"Blog"');

    $html = $this->get('/blog/'.$post->slug)->assertOk()->getContent();
    expect($html)->toContain('<h1 class="h2">Choosing bricks for a 5 marla house</h1>')
        ->toContain('<p>Check the size and colour.</p>')
        ->not->toContain('alert(1)')
        ->toContain('<meta name="description" content="What to look for when the bricks for your red structure arrive on site.">')
        ->toContain('<link rel="canonical" href="'.rtrim((string) config('ss.public_site_url'), '/').'/blog/'.$post->slug.'">');

    preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
    $graph = collect(json_decode($m[1], true)['@graph']);
    $article = $graph->firstWhere('@type', 'BlogPosting');
    expect($article)->not->toBeNull()
        ->and($article['headline'])->toBe('Choosing bricks for a 5 marla house')
        ->and($article['author'])->toBe(['@id' => rtrim((string) config('ss.public_site_url'), '/').'/#org']) // the company, no invented person
        ->and($article['articleSection'])->toBe('Materials')
        ->and($article)->toHaveKeys(['datePublished', 'publisher', 'mainEntityOfPage'])
        ->and($graph->firstWhere('@type', 'BreadcrumbList')['itemListElement'])->toHaveCount(3)
        ->and($graph->pluck('@type')->all())->not->toContain('Review');

    $sitemap = app(SitemapBuilder::class)->build()->render();
    expect($sitemap)->toContain('/blog</loc>')->toContain('/blog/'.$post->slug.'</loc>');

    $this->getJson('/api/v1/posts')->assertOk()->assertJsonPath('data.0.slug', $post->slug)->assertJsonPath('data.0.category.name', 'Materials');
    $this->getJson('/api/v1/posts/'.$post->slug)->assertOk()->assertJsonPath('data.body_html', '<p>Check the size and colour.</p>');
    $this->get('/blog?category=materials')->assertOk();
    $this->get('/blog?category=nope')->assertNotFound();

    // A real, named author is used as Person; noindex via seo_meta keeps the post out of the sitemap.
    $post->update(['author_name' => 'A. Writer']);
    $html = $this->get('/blog/'.$post->slug)->getContent();
    expect($html)->toContain('"author":{"@type":"Person","name":"A. Writer"}');
    $post->seoMeta()->create(['locale' => 'en', 'robots_index' => false, 'robots_follow' => true, 'sitemap_include' => true]);
    expect(app(SitemapBuilder::class)->build()->render())->not->toContain('/blog/'.$post->slug.'</loc>');
});

it('shows blog links only once a post is published, and exports the blog pages', function (): void {
    NavigationItem::query()->create(['menu' => 'footer', 'group_heading' => 'Guides', 'label' => 'Blog', 'link_type' => 'url', 'url' => '/blog', 'is_active' => true, 'sort' => 99])->publish();
    $post = blogPost();

    expect($this->get('/')->getContent())->toContain('href="/blog"');

    $out = storage_path('framework/testing/blog-export-'.uniqid());
    try {
        $this->artisan('site:export', ['--out' => $out, '--base-url' => 'https://static.example.pk'])->assertSuccessful();
        expect(is_file($out.'/blog/index.html'))->toBeTrue()
            ->and(is_file($out.'/blog/'.$post->slug.'/index.html'))->toBeTrue();
        $page = (string) file_get_contents($out.'/blog/'.$post->slug.'/index.html');
        expect($page)->toContain('href="../../site/css/site.css?v=')
            ->toContain('href="../../blog/index.html"') // "Blog" link back to the exported list
            ->and((string) file_get_contents($out.'/index.html'))->toContain('href="blog/index.html"')
            ->and((string) file_get_contents($out.'/sitemap.xml'))->toContain('https://static.example.pk/blog/'.$post->slug);
    } finally {
        File::deleteDirectory($out);
    }
});

it('keeps edits of a published post as drafts until publish, previews them, and 301s a changed slug', function (): void {
    $editor = staff('content_editor');
    $post = blogPost();
    $old = $post->slug;

    $post->saveDraft(['title' => 'Choosing bricks (updated)', 'slug' => 'choosing-bricks'], $editor);
    $this->get('/blog/'.$old)->assertOk()->assertDontSee('Choosing bricks (updated)');

    $this->actingAs($editor);
    $preview = EditPost::previewUrl($post->fresh());
    $this->get($preview)->assertOk()->assertSee('Choosing bricks (updated)')->assertSee('Preview: not published')
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    $this->get(preg_replace('/signature=[^&]+/', 'signature=bad', $preview))->assertForbidden();

    $post->fresh()->publish();
    $this->get('/blog/choosing-bricks')->assertOk()->assertSee('Choosing bricks (updated)');
    expect(Redirect::query()->where('from_path', '/blog/'.$old)->value('to_url'))->toBe('/blog/choosing-bricks');
    $this->get('/blog/'.$old)->assertRedirect('/blog/choosing-bricks');
    expect($post->fresh()->revisions()->count())->toBe(2);
});

it('lets editors draft posts while publishing needs publish_content (5.2 content row)', function (): void {
    $editor = staff('content_editor');
    $this->actingAs($editor);

    Livewire::test(CreatePost::class)
        ->fillForm(['title' => 'Site visit checklist', 'slug' => 'site-visit-checklist', 'body' => '<p>Bring your plot papers.</p>'])
        ->call('create')
        ->assertHasNoFormErrors();
    $post = Post::query()->where('slug', 'site-visit-checklist')->firstOrFail();
    expect($post->status->value)->toBe('draft');
    $this->get('/blog/site-visit-checklist')->assertNotFound();

    Livewire::test(EditPost::class, ['record' => $post->getRouteKey()])->assertActionVisible('publish');
    Role::findByName('content_editor')->revokePermissionTo('publish_content');
    $this->actingAs($editor->fresh());
    Livewire::test(EditPost::class, ['record' => $post->getRouteKey()])->assertActionHidden('publish')->assertActionVisible('saveDraft');

    foreach (['super_admin' => 200, 'admin' => 200, 'content_editor' => 200, 'sales' => 200, 'viewer' => 200] as $role => $status) {
        $this->actingAs(staff($role))->get('/admin/posts')->assertStatus($status);
        $this->actingAs(staff($role))->get('/admin/post-categories')->assertStatus($status);
    }
    $this->actingAs(staff('sales'))->get('/admin/posts/create')->assertForbidden();
    $this->actingAs(staff('viewer'))->get('/admin/posts/'.$post->id.'/edit')->assertForbidden();
});
