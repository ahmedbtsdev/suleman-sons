<?php

declare(strict_types=1);

use App\Filament\Clusters\Settings\Pages\ManageMailSettings;
use App\Models\EmailLog;
use App\Services\Mail\MailConfigurator;
use App\Settings\MailSettings;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;

// Test 48 + M3 acceptance: the test email reaches the log mailer; a failing transport shows the real error.

final class AlwaysFailingTransport extends AbstractTransport
{
    protected function doSend(SentMessage $message): void
    {
        throw new TransportException('Expected response code "250" but got code "535", with message "535 Authentication failed".');
    }

    public function __toString(): string
    {
        return 'failing://';
    }
}

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Mail::extend('failing', fn () => new AlwaysFailingTransport);
    config(['mail.mailers.failing' => ['transport' => 'failing']]);
});

it('sends the test email through the log mailer and records it', function (): void {
    $settings = app(MailSettings::class);
    $settings->use_admin_settings = true;
    $settings->mailer = 'log';
    $settings->save();

    $error = app(MailConfigurator::class)->sendTest('owner@example.test', app(MailSettings::class));

    expect($error)->toBeNull();
    $log = EmailLog::sole();
    expect($log->status)->toBe('sent')->and($log->to_address)->toBe('owner@example.test');
});

it('surfaces the exact transport exception message', function (): void {
    $settings = app(MailSettings::class);
    $settings->use_admin_settings = true;
    $settings->mailer = 'failing';
    $settings->save();

    $error = app(MailConfigurator::class)->sendTest('owner@example.test', app(MailSettings::class));

    expect($error)->toContain('535 Authentication failed');
    expect(EmailLog::sole()->status)->toBe('failed')
        ->and(EmailLog::sole()->error)->toContain('535 Authentication failed');
});

it('shows the transport error in the admin "Send test email" action', function (): void {
    $settings = app(MailSettings::class);
    $settings->use_admin_settings = true;
    $settings->mailer = 'failing';
    $settings->save();

    $this->actingAs(staff('super_admin'));

    Livewire::test(ManageMailSettings::class)
        ->callAction('sendTestEmail', ['recipient' => 'owner@example.test'])
        ->assertNotified('Test email failed');

    expect(EmailLog::sole()->error)->toContain('535 Authentication failed');
});

it('stores the SMTP password encrypted and redacts it in the activity log', function (): void {
    $this->actingAs(staff('super_admin'));

    Livewire::test(ManageMailSettings::class)
        ->fillForm(['host' => 'smtp.example.test', 'password' => 'S3cret-pass', 'timeout' => 10, 'mailer' => 'smtp'])
        ->call('save')
        ->assertHasNoFormErrors();

    $raw = DB::table('settings')->where('group', 'mail')->where('name', 'password')->value('payload');
    expect($raw)->not->toContain('S3cret-pass');
    expect(app(MailSettings::class)->password)->toBe('S3cret-pass');

    $activity = Activity::query()->where('log_name', 'settings')->latest('id')->first();
    expect(json_encode($activity->properties))->not->toContain('S3cret-pass')->toContain('[redacted]');
});

it('applies admin SMTP settings to the runtime mail config', function (): void {
    $settings = app(MailSettings::class);
    $settings->use_admin_settings = true;
    $settings->mailer = 'smtp';
    $settings->host = 'smtp.example.test';
    $settings->port = 2525;
    $settings->from_address = 'no-reply@example.test';
    $settings->save();

    app(MailConfigurator::class)->apply();

    expect(config('mail.mailers.smtp.host'))->toBe('smtp.example.test')
        ->and(config('mail.from.address'))->toBe('no-reply@example.test');
});
