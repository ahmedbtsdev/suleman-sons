<?php

declare(strict_types=1);

use App\Models\PageSection;
use App\Models\TeamMember;
use App\Services\Content\ContentVersion;

// Home "Our team" section (owner request 2026-11-27): after How we work, CEO featured, then the others.

beforeEach(function (): void {
    seedSite();
});

it('shows the team right after How we work, with the CEO featured first', function (): void {
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('id="our-team"')
        ->and(strpos($html, 'id="why-choose"'))->toBeLessThan(strpos($html, 'id="our-team"'))
        ->and(strpos($html, 'id="our-team"'))->toBeLessThan(strpos($html, 'id="construction-services"'))
        ->and($html)->toContain('Munir Suleman')->toContain('Chief Executive Officer')->toContain('18+')
        ->and($html)->toContain('Mushtaq Suleman')->toContain('Managing Director')->toContain('20+')
        ->and($html)->toContain('Qadeer Suleman')->toContain('Chief Manager')->toContain('15+')
        ->and(strpos($html, 'Munir Suleman'))->toBeLessThan(strpos($html, 'Mushtaq Suleman'));

    expect(TeamMember::query()->where('name', 'Munir Suleman')->firstOrFail()->photo?->file())->not->toBeNull();
});

it('hides members turned off in the admin and the whole section when it is hidden', function (): void {
    TeamMember::query()->where('name', 'Qadeer Suleman')->update(['show_on_site' => false]);
    ContentVersion::bump();
    expect($this->get('/')->getContent())->not->toContain('Qadeer Suleman')->toContain('Munir Suleman');

    PageSection::query()->where('key', 'our-team')->update(['is_visible' => false]);
    ContentVersion::bump();
    expect($this->get('/')->getContent())->not->toContain('id="our-team"');
});
