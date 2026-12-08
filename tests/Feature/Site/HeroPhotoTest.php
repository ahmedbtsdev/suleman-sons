<?php

declare(strict_types=1);

use App\Models\PageSection;
use App\Services\Content\ContentVersion;

// Owner request 2026-12-08: no photo after the hero 3D build; the build stays as the final frame.

beforeEach(function (): void {
    seedSite();
});

it('shows no photo or image preload in the hero once the hero image is cleared', function (): void {
    $section = PageSection::query()->where('key', 'hero')->firstOrFail();
    $content = $section->content;
    $content['en']['hero_image'] = null;
    $section->content = $content;
    $section->save();
    ContentVersion::bump();

    $html = $this->get('/')->assertOk()->getContent();
    preg_match('#<div class="m-photo"[^>]*>.*?</div>\s*</div>#s', $html, $m);

    expect($m[0])->toContain('hidden')->not->toContain('<img')
        ->and($html)->not->toContain('<link rel="preload" as="image"')
        ->and($html)->toContain('id="hero-model"');
});
