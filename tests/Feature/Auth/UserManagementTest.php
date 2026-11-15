<?php

declare(strict_types=1);

use App\Actions\Users\InviteUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use App\Notifications\UserInvitationNotification;
use App\Support\PiiMasker;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

// Test 22: only a super_admin can create a super_admin; the last super_admin cannot be deleted.

beforeEach(function (): void {
    seedRoles();
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Notification::fake();
});

it('lets only a super_admin invite a super_admin', function (): void {
    $admin = staff('admin');
    $super = staff('super_admin');

    expect(fn () => app(InviteUser::class)->handle('X', 'x@example.test', 'super_admin', $admin))
        ->toThrow(AuthorizationException::class);
    expect(User::where('email', 'x@example.test')->exists())->toBeFalse();

    $result = app(InviteUser::class)->handle('Y', 'y@example.test', 'super_admin', $super);
    expect($result['user']->hasRole('super_admin'))->toBeTrue();
    Notification::assertSentTo($result['user'], UserInvitationNotification::class);
});

it('hides the super_admin role from admins in the invite form', function (): void {
    $this->actingAs(staff('admin'));

    Livewire::test(ListUsers::class)
        ->callAction('invite', ['name' => 'Z', 'email' => 'z@example.test', 'role' => 'super_admin'])
        ->assertHasActionErrors(['role']);

    expect(User::where('email', 'z@example.test')->exists())->toBeFalse();

    Livewire::test(ListUsers::class)
        ->callAction('invite', ['name' => 'Z', 'email' => 'z@example.test', 'role' => 'sales'])
        ->assertHasNoActionErrors();

    expect(User::where('email', 'z@example.test')->first()->hasRole('sales'))->toBeTrue();
});

it('does not let an admin edit or delete a super_admin', function (): void {
    $admin = staff('admin');
    $super = staff('super_admin');

    expect($admin->can('update', $super))->toBeFalse()
        ->and($admin->can('delete', $super))->toBeFalse();

    $this->actingAs($admin)->get(UserResource::getUrl('edit', ['record' => $super]))->assertForbidden();
});

it('never deletes the last super_admin and never lets a user delete themselves', function (): void {
    $super = staff('super_admin');
    $admin = staff('admin');

    expect($super->can('delete', $super))->toBeFalse()   // self + last super admin
        ->and($admin->can('delete', $admin))->toBeFalse();

    $second = staff('super_admin');
    expect($super->can('delete', $second))->toBeTrue();

    $second->delete();
    expect($super->fresh()->can('delete', $super))->toBeFalse();
});

it('cannot demote the last super_admin', function (): void {
    $super = staff('super_admin');
    $this->actingAs($super);

    Livewire::test(EditUser::class, ['record' => $super->getRouteKey()])
        ->assertFormFieldDisabled('role')
        ->fillForm(['role' => 'viewer', 'is_active' => false])
        ->call('save');

    $super->refresh();
    expect($super->hasRole('super_admin'))->toBeTrue()
        ->and($super->is_active)->toBeTrue();
});

it('masks phone numbers', function (): void {
    expect(PiiMasker::phone('03001234567'))->toBe('0300•••••67');
});
