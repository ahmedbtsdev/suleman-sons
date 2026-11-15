<?php

declare(strict_types=1);

use App\Models\Faq;
use App\Models\Service;
use App\Models\User;
use Illuminate\Support\Facades\URL;

// Test 38: the preview URL works only when signed, sends noindex and shows the draft.

beforeEach(function (): void {
    seedSite();
});

it('requires a valid signature', function (): void {
    $service = Service::query()->firstOrFail();
    $user = staff('content_editor');

    $this->get(route('preview.show', ['model' => 'service', 'id' => $service->id, 'user' => $user->id]))->assertForbidden();

    $expired = URL::temporarySignedRoute('preview.show', now()->subMinute(), ['model' => 'service', 'id' => $service->id, 'user' => $user->id]);
    $this->get($expired)->assertForbidden();
});

it('renders the draft with noindex and the preview banner', function (): void {
    $user = staff('content_editor');
    $service = Service::query()->where('slug', 'grey-structure')->firstOrFail();
    $service->saveDraft(['name' => 'Grey Structure (preview me)'], $user);

    $url = URL::temporarySignedRoute('preview.show', now()->addMinutes(30), ['model' => 'service', 'id' => $service->id, 'user' => $user->id]);

    $this->get($url)
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertSee('Preview: not published')
        ->assertSee('Grey Structure (preview me)');

    $this->get('/')->assertDontSee('Grey Structure (preview me)');
});

it('includes a brand-new draft record in its own preview and in "all drafts"', function (): void {
    $user = staff('content_editor');
    $faq = Faq::create(['number_label' => 'Q09', 'question' => ['en' => 'Brand new draft FAQ?'], 'answer' => ['en' => '<p>x</p>'], 'column' => 1, 'sort' => 90]);

    $own = URL::temporarySignedRoute('preview.show', now()->addMinutes(30), ['model' => 'faq', 'id' => $faq->id, 'user' => $user->id]);
    $this->get($own)->assertOk()->assertSee('Brand new draft FAQ?');

    $other = Faq::query()->where('number_label', 'Q01')->firstOrFail();
    $all = URL::temporarySignedRoute('preview.show', now()->addMinutes(30), ['model' => 'faq', 'id' => $other->id, 'user' => $user->id, 'all' => 1]);
    $this->get($all)->assertOk()->assertSee('Brand new draft FAQ?');

    $notAll = URL::temporarySignedRoute('preview.show', now()->addMinutes(30), ['model' => 'faq', 'id' => $other->id, 'user' => $user->id]);
    $this->get($notAll)->assertOk()->assertDontSee('Brand new draft FAQ?');
});

it('refuses users who may not view the record', function (): void {
    $service = Service::query()->firstOrFail();
    $noRole = User::factory()->create();

    $url = URL::temporarySignedRoute('preview.show', now()->addMinutes(30), ['model' => 'service', 'id' => $service->id, 'user' => $noRole->id]);
    $this->get($url)->assertForbidden();
});
