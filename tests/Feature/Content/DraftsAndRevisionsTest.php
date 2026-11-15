<?php

declare(strict_types=1);

use App\Cms\ContentOverlay;
use App\Cms\HomeViewModel;
use App\Enums\ContentStatus;
use App\Filament\Resources\Pages\EditDraftableRecord;
use App\Filament\Resources\PageSections\Pages\EditPageSection;
use App\Filament\Resources\RelationManagers\RevisionsRelationManager;
use App\Models\ContentRevision;
use App\Models\Faq;
use App\Models\PageSection;
use App\Models\Service;
use App\Services\Content\ContentVersion;
use Filament\Facades\Filament;
use Livewire\Livewire;

// Tests 36 and 37 (BACKEND-PLAN 16.2) + M4 acceptance (draft → preview → publish → restore).

beforeEach(function (): void {
    seedSite();
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

function homeVm(): HomeViewModel
{
    return new HomeViewModel(ContentOverlay::none(), 'en');
}

it('never shows draft records or pending changes on the public page until publish', function (): void {
    // A brand-new record is a draft and is invisible.
    $draft = Faq::create(['number_label' => 'Q09', 'question' => ['en' => 'Draft question?'], 'answer' => ['en' => '<p>Draft</p>'], 'column' => 2, 'sort' => 99]);
    expect($draft->status)->toBe(ContentStatus::Draft);
    expect(homeVm()->faqColumns[2]->pluck('id'))->not->toContain($draft->id);
    $this->get('/')->assertOk()->assertDontSee('Draft question?');

    // Editing a published record keeps the live copy untouched.
    $service = Service::query()->where('slug', 'red-structure')->firstOrFail();
    $service->saveDraft(['name' => 'Red Structure (draft)'], staff('admin'));
    $service->refresh();

    expect($service->hasPendingChanges())->toBeTrue()
        ->and($service->t('name'))->toBe('Red Structure')
        ->and(homeVm()->services->firstWhere('id', $service->id)->t('name'))->toBe('Red Structure');
    $this->get('/')->assertDontSee('Red Structure (draft)');

    // Publish: visible, a revision is written and the content version bumps.
    $version = ContentVersion::current();
    $revisions = $service->revisions()->count();

    $service->publish(staff('admin'));
    $service->refresh();

    expect($service->t('name'))->toBe('Red Structure (draft)')
        ->and($service->hasPendingChanges())->toBeFalse()
        ->and($service->revisions()->count())->toBe($revisions + 1)
        ->and(ContentVersion::current())->toBeGreaterThan($version);
    $this->get('/')->assertSee('Red Structure (draft)');

    $draft->publish();
    $this->get('/')->assertSee('Draft question?');
});

it('restores a revision into pending changes, never directly to live', function (): void {
    $section = PageSection::query()->where('key', 'hero')->firstOrFail();
    $first = $section->revisions()->firstOrFail(); // seeded v1

    $content = $section->content;
    $content['en']['headline_line_1'] = 'A new headline.';
    $section->saveDraft(['content' => $content]);
    $section->refresh()->publish();
    expect($section->refresh()->contentFor('en')['headline_line_1'])->toBe('A new headline.');

    $section->restoreRevision($first);
    $section->refresh();

    expect($section->contentFor('en')['headline_line_1'])->toBe('A new headline.') // live unchanged
        ->and($section->hasPendingChanges())->toBeTrue()
        ->and($section->withPendingChanges()->contentFor('en')['headline_line_1'])->toBe('Building Your Vision.');

    $section->publish();
    expect($section->refresh()->contentFor('en')['headline_line_1'])->toBe('Building Your Vision.')
        ->and(ContentRevision::query()->where('revisionable_id', $section->id)->where('revisionable_type', PageSection::class)->count())->toBe(3);
});

it('lets an editor draft a hero headline, publish it and restore the previous revision to draft', function (): void {
    $editor = staff('content_editor');
    $this->actingAs($editor);
    $hero = PageSection::query()->where('key', 'hero')->firstOrFail();

    Livewire::test(EditPageSection::class, ['record' => $hero->getRouteKey()])
        ->fillForm(['content.en.headline_line_1' => 'Your plot, our promise.'])
        ->callAction('saveDraft')
        ->assertNotified('Draft saved');

    $hero->refresh();
    expect($hero->contentFor('en')['headline_line_1'])->toBe('Building Your Vision.')
        ->and($hero->withPendingChanges()->contentFor('en')['headline_line_1'])->toBe('Your plot, our promise.');

    // Preview link from the page (signed) shows the draft.
    $url = EditDraftableRecord::previewUrl($hero);
    $this->get($url)->assertOk()->assertSee('Your plot, our promise.');

    Livewire::test(EditPageSection::class, ['record' => $hero->getRouteKey()])
        ->callAction('publish')
        ->assertNotified('Published');
    expect($hero->refresh()->contentFor('en')['headline_line_1'])->toBe('Your plot, our promise.');

    $previous = $hero->revisions()->where('version', 1)->firstOrFail();
    Livewire::test(RevisionsRelationManager::class, [
        'ownerRecord' => $hero,
        'pageClass' => EditPageSection::class,
    ])->callTableAction('restore', $previous);

    $hero->refresh();
    expect($hero->contentFor('en')['headline_line_1'])->toBe('Your plot, our promise.')
        ->and($hero->withPendingChanges()->contentFor('en')['headline_line_1'])->toBe('Building Your Vision.');
});

it('schedules a draft and publishes it when due', function (): void {
    $faq = Faq::create(['number_label' => 'Q10', 'question' => ['en' => 'Scheduled?'], 'answer' => ['en' => '<p>Yes</p>'], 'column' => 1, 'sort' => 50]);
    $faq->schedule(now()->addHour());
    expect($faq->refresh()->status)->toBe(ContentStatus::Scheduled);

    $this->artisan('content:publish-scheduled')->assertSuccessful();
    expect($faq->refresh()->status)->toBe(ContentStatus::Scheduled);

    $this->travel(2)->hours();
    $this->artisan('content:publish-scheduled')->assertSuccessful();
    expect($faq->refresh()->status)->toBe(ContentStatus::Published)
        ->and($faq->revisions()->first()->event)->toBe('scheduled_published');
});

it('hides a section and its menu links when it is not visible', function (): void {
    PageSection::query()->where('key', 'faqs')->update(['is_visible' => false]);
    $vm = homeVm();

    expect($vm->visible('faqs'))->toBeFalse()
        ->and($vm->nav['mega']->flatten()->pluck('anchor'))->not->toContain('#faqs')
        ->and($vm->nav['footer']->flatten()->pluck('anchor'))->not->toContain('#faqs');
});
