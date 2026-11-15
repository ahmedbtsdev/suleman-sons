<?php

declare(strict_types=1);

use App\Filament\Pages\Auth\Login;
use App\Notifications\RepeatedLoginFailuresNotification;
use App\Services\Auth\LoginThrottle;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Notification;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

// Test 24: lockout after 10 failures per email + IP; other IPs unaffected; 30 failures notify super_admins.

beforeEach(function (): void {
    seedRoles();
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Notification::fake();
});

function failLogin(string $email): Testable
{
    return Livewire::test(Login::class)
        ->fillForm(['email' => $email, 'password' => 'wrong-password'])
        ->call('authenticate');
}

it('locks the email + IP pair after 10 failures within 15 minutes', function (): void {
    $user = staff('sales', mfa: false);

    for ($i = 0; $i < 10; $i++) {
        failLogin($user->email)->assertHasFormErrors(['email']);
        // Stay under Filament's own 5/min limiter while remaining inside the 15-minute window.
        $this->travel(21)->seconds();
    }

    // The correct password is now refused for this pair, with the generic lockout message.
    Livewire::test(Login::class)
        ->fillForm(['email' => $user->email, 'password' => 'password'])
        ->call('authenticate')
        ->assertHasFormErrors(['email'])
        ->assertSee('Too many attempts. Try again in');
    $this->assertGuest();

    // After 15 minutes the pair is unlocked.
    $this->travel(16)->minutes();
    Livewire::test(Login::class)
        ->fillForm(['email' => $user->email, 'password' => 'password'])
        ->call('authenticate')
        ->assertHasNoFormErrors();
    $this->assertAuthenticatedAs($user);
});

it('does not lock the same email from a different IP (no lockout DoS)', function (): void {
    $user = staff('sales', mfa: false);
    $throttle = app(LoginThrottle::class);

    for ($i = 0; $i < 10; $i++) {
        $throttle->recordFailure($user->email, '203.0.113.9');
    }

    expect($throttle->isLocked($user->email, '203.0.113.9'))->toBeTrue()
        ->and($throttle->isLocked($user->email, '127.0.0.1'))->toBeFalse();

    // The test client's IP (127.0.0.1) can still sign in with the right password.
    Livewire::test(Login::class)
        ->fillForm(['email' => $user->email, 'password' => 'password'])
        ->call('authenticate')
        ->assertHasNoFormErrors();
    $this->assertAuthenticatedAs($user);
});

it('notifies every super_admin after 30 failures across IPs within an hour', function (): void {
    $supers = collect([staff('super_admin'), staff('super_admin')]);
    $admin = staff('admin');
    $target = staff('sales');
    $throttle = app(LoginThrottle::class);

    for ($i = 0; $i < 29; $i++) {
        $throttle->recordFailure($target->email, '198.51.100.'.$i);
    }
    Notification::assertNothingSent();

    $throttle->recordFailure($target->email, '198.51.100.200');

    Notification::assertSentTo($supers, RepeatedLoginFailuresNotification::class);
    Notification::assertNotSentTo($admin, RepeatedLoginFailuresNotification::class);
    // No account lock from another IP.
    expect($throttle->isLocked($target->email, '127.0.0.1'))->toBeFalse();
});
