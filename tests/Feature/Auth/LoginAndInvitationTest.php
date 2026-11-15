<?php

declare(strict_types=1);

use App\Actions\Users\InviteUser;
use App\Filament\Pages\Auth\AcceptInvitation;
use App\Filament\Pages\Auth\Login;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

// Test 23: inactive users cannot log in; invitation acceptance with valid / expired / reused tokens.

beforeEach(function (): void {
    seedRoles();
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Notification::fake();
});

function attemptLogin(string $email, string $password): Testable
{
    return Livewire::test(Login::class)
        ->fillForm(['email' => $email, 'password' => $password])
        ->call('authenticate');
}

it('logs an active staff user in and audits it', function (): void {
    $user = staff('sales', mfa: false);

    attemptLogin($user->email, 'password')->assertHasNoFormErrors();

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->last_login_at)->not->toBeNull()
        ->and(DB::table('activity_log')->where('log_name', 'auth')->where('event', 'login')->exists())->toBeTrue();
});

it('forces a staff user without MFA to enrol before using the panel', function (): void {
    $user = staff('admin', mfa: false);

    $this->actingAs($user)->get('/admin')->assertRedirectContains('multi-factor-authentication/set-up');

    $user->forceFill(['app_authentication_secret' => 'JBSWY3DPEHPK3PXP'])->save();
    $this->actingAs($user->fresh())->get('/admin')->assertOk();
});

it('refuses an inactive user', function (): void {
    $user = staff('sales', ['is_active' => false]);

    attemptLogin($user->email, 'password')->assertHasFormErrors(['email']);

    $this->assertGuest();
});

it('refuses a user without a role and an invited user without a password', function (): void {
    $noRole = User::factory()->create();
    attemptLogin($noRole->email, 'password')->assertHasFormErrors(['email']);

    $invited = app(InviteUser::class)->handle('New', 'new@example.test', 'sales', staff('admin'))['user'];
    expect($invited->canAccessPanel(Filament::getPanel('admin')))->toBeFalse();
    $this->assertGuest();
});

it('ends the sessions of a deactivated user', function (): void {
    $user = staff('sales', mfa: false);
    DB::table('sessions')->insert(['id' => 'abc', 'user_id' => $user->id, 'payload' => 'x', 'last_activity' => time()]);

    $user->update(['is_active' => false]);

    expect(DB::table('sessions')->where('user_id', $user->id)->count())->toBe(0);
});

it('accepts a valid invitation, verifies the email and logs the user in', function (): void {
    $result = app(InviteUser::class)->handle('New Person', 'new@example.test', 'content_editor', staff('admin'));

    $this->get(route('invitation.accept', ['token' => $result['token']]))->assertOk()->assertSee('Set your password');

    Livewire::test(AcceptInvitation::class, ['token' => $result['token']])
        ->fillForm(['password' => 'Str0ng#Password!', 'passwordConfirmation' => 'Str0ng#Password!'])
        ->call('accept')
        ->assertHasNoFormErrors()
        ->assertRedirect();

    $user = $result['user']->fresh();
    expect($user->email_verified_at)->not->toBeNull()
        ->and($result['invitation']->fresh()->accepted_at)->not->toBeNull();
    $this->assertAuthenticatedAs($user);
});

it('enforces the password policy on acceptance', function (): void {
    $result = app(InviteUser::class)->handle('New Person', 'new@example.test', 'sales', staff('admin'));

    Livewire::test(AcceptInvitation::class, ['token' => $result['token']])
        ->fillForm(['password' => 'short', 'passwordConfirmation' => 'short'])
        ->call('accept')
        ->assertHasFormErrors(['password']);
});

it('rejects an expired invitation', function (): void {
    $result = app(InviteUser::class)->handle('Late', 'late@example.test', 'sales', staff('admin'));
    $this->travel(73)->hours();

    $this->get(route('invitation.accept', ['token' => $result['token']]))->assertOk()->assertSee('Invitation not valid');

    Livewire::test(AcceptInvitation::class, ['token' => $result['token']])->call('accept');
    expect($result['user']->fresh()->password)->toBeNull();
    $this->assertGuest();
});

it('rejects a reused invitation and a resent (superseded) token', function (): void {
    $admin = staff('admin');
    $result = app(InviteUser::class)->handle('Once', 'once@example.test', 'sales', $admin);
    $resent = app(InviteUser::class)->resend($result['user'], $admin);

    // The first token was invalidated by "Resend".
    $this->get(route('invitation.accept', ['token' => $result['token']]))->assertSee('Invitation not valid');

    Livewire::test(AcceptInvitation::class, ['token' => $resent['token']])
        ->fillForm(['password' => 'Str0ng#Password!', 'passwordConfirmation' => 'Str0ng#Password!'])
        ->call('accept');

    auth()->logout();
    $this->get(route('invitation.accept', ['token' => $resent['token']]))->assertSee('Invitation not valid');
});
