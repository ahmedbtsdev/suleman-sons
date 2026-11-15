<?php

declare(strict_types=1);

use App\Filament\Resources\Services\Pages\EditService;
use App\Models\Service;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

// Test 21: a content_editor without publish_content cannot publish (action hidden, direct call forbidden).

beforeEach(function (): void {
    seedSite();
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('hides Publish and Schedule from an editor without publish_content and refuses a direct call', function (): void {
    Notification::fake();
    Role::findByName('content_editor')->revokePermissionTo('publish_content');
    $editor = staff('content_editor');
    $admin = staff('admin');
    $this->actingAs($editor);

    $service = Service::query()->where('slug', 'planning-estimation')->firstOrFail();

    $page = Livewire::test(EditService::class, ['record' => $service->getRouteKey()])
        ->assertActionVisible('saveDraft')
        ->assertActionVisible('preview')
        ->assertActionHidden('publish')
        ->assertActionHidden('schedule');

    $page->fillForm(['name' => 'Planning (editor draft)'])->callAction('saveDraft');
    expect($service->refresh()->t('name'))->toBe('Planning & Estimation')
        ->and($service->hasPendingChanges())->toBeTrue();

    // A forged Livewire call to the hidden action is refused (Filament does not mount hidden actions;
    // the action body also aborts without publish_content).
    $page->call('mountAction', 'publish');
    $page->call('callMountedAction');
    expect($service->refresh()->t('name'))->toBe('Planning & Estimation')
        ->and($service->hasPendingChanges())->toBeTrue();

    // Admins were told a draft awaits publishing.
    Notification::assertSentTo($admin, DatabaseNotification::class);
    Notification::assertNotSentTo($editor, DatabaseNotification::class);
});

it('lets an editor with publish_content publish', function (): void {
    $this->actingAs(staff('content_editor'));
    $service = Service::query()->where('slug', 'planning-estimation')->firstOrFail();

    Livewire::test(EditService::class, ['record' => $service->getRouteKey()])
        ->assertActionVisible('publish')
        ->fillForm(['name' => 'Planning & Estimation (new)'])
        ->callAction('publish');

    expect($service->refresh()->t('name'))->toBe('Planning & Estimation (new)');
});

it('lets viewers and sales read content but not edit it', function (): void {
    $service = Service::query()->firstOrFail();

    foreach (['viewer', 'sales'] as $role) {
        /** @var User $user */
        $user = staff($role);
        expect($user->can('viewAny', Service::class))->toBeTrue()
            ->and($user->can('update', $service))->toBeFalse();
    }
});
