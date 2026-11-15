<?php

declare(strict_types=1);

use App\Models\Page;
use App\Models\PageSection;
use App\Models\Service;
use App\Services\Content\ContentVersion;

// M5: legal/generic pages, simple project and service templates, hidden sections and their links.

beforeEach(function (): void {
    seedSite();
});

it('keeps legal pages hidden while they are drafts and serves them once published', function (): void {
    $this->get('/privacy')->assertNotFound();
    $this->get('/')->assertSee('<span>Privacy</span>', false);

    $privacy = Page::query()->where('slug', 'privacy')->firstOrFail();
    $privacy->saveDraft(['body' => '<p>Our privacy text.</p>']);
    $privacy->publish();

    $this->get('/privacy')->assertOk()->assertSee('Our privacy text.');
    $this->get('/')->assertSee('href="'.url('/privacy').'"', false);
});

it('serves project and service pages, with noindex for sample projects', function (): void {
    $this->get('/projects')->assertOk()->assertSee('Double storey family home');
    $this->get('/projects/double-storey-family-home')->assertOk()->assertHeader('X-Robots-Tag', 'noindex')->assertSee('Residential');
    $this->get('/services/red-structure')->assertOk()->assertSee('Enquire about Red Structure');
    $this->get('/services/does-not-exist')->assertNotFound();

    $draft = Service::create(['slug' => 'draft-service', 'number_label' => '08', 'name' => ['en' => 'Draft service'], 'short_description' => ['en' => 'x'], 'scope_items' => ['en' => []], 'enquiry_type' => 'x', 'sort' => 99]);
    $this->get('/services/'.$draft->slug)->assertNotFound();
});

it('drops a hidden section and every link pointing at it', function (): void {
    PageSection::query()->where('key', 'construction-process')->update(['is_visible' => false]);
    ContentVersion::bump();

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->not->toContain('id="construction-process"')
        ->and($html)->not->toContain('href="#construction-process"')
        ->and($html)->toContain('id="project-portfolio"');
});

it('reflects a published hero headline change on the page', function (): void {
    $hero = PageSection::query()->where('key', 'hero')->firstOrFail();
    $content = $hero->content;
    $content['en']['headline_line_2'] = 'Constructing Tomorrow.';
    $hero->saveDraft(['content' => $content]);

    $this->get('/')->assertDontSee('Constructing Tomorrow.')->assertSee('Constructing Your Future.');

    $hero->refresh()->publish();
    $this->get('/')->assertSee('Constructing Tomorrow.');
});
