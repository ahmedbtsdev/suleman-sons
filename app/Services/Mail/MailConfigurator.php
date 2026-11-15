<?php

declare(strict_types=1);

namespace App\Services\Mail;

use App\Models\EmailLog;
use App\Settings\MailSettings;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * BACKEND-PLAN 9.2: applies MailSettings to the runtime mail config when
 * use_admin_settings=true, and sends the synchronous "test email".
 */
final class MailConfigurator
{
    public function apply(?MailSettings $settings = null): void
    {
        try {
            if (! Schema::hasTable('settings')) {
                return;
            }

            $settings ??= app(MailSettings::class);

            if (! $settings->use_admin_settings) {
                return;
            }
        } catch (Throwable) {
            return; // settings not migrated yet
        }

        config([
            'mail.default' => $settings->mailer,
            'mail.mailers.smtp.host' => $settings->host,
            'mail.mailers.smtp.port' => $settings->port,
            'mail.mailers.smtp.scheme' => $settings->encryption === 'ssl' ? 'smtps' : null,
            'mail.mailers.smtp.username' => $settings->username,
            'mail.mailers.smtp.password' => $settings->password,
            'mail.mailers.smtp.timeout' => $settings->timeout,
        ]);

        if (filled($settings->from_address)) {
            config(['mail.from.address' => $settings->from_address, 'mail.from.name' => $settings->from_name ?: config('app.name')]);
        }

        if (filled($settings->reply_to)) {
            config(['mail.reply_to' => ['address' => $settings->reply_to, 'name' => $settings->from_name]]);
        }

        app('mail.manager')->purge('smtp');
        app('mail.manager')->purge($settings->mailer);
    }

    /**
     * Sends the test email synchronously and returns null on success or the exact
     * transport error message on failure. Every attempt goes to email_logs.
     */
    public function sendTest(string $to, ?MailSettings $settings = null): ?string
    {
        $this->apply($settings);

        $subject = 'Test email from '.config('app.name');
        $error = null;

        try {
            Mail::mailer($settings?->use_admin_settings ? $settings->mailer : null)
                ->raw('This is a test email from the Suleman Sons CMS. If you can read this, the mail settings work.', function (Message $message) use ($to, $subject): void {
                    $message->to($to)->subject($subject);
                });
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }

        EmailLog::create([
            'template_key' => 'mail_settings_test',
            'to_address' => $to,
            'subject' => $subject,
            'status' => $error === null ? 'sent' : 'failed',
            'error' => $error,
            'sent_at' => now(),
        ]);

        return $error;
    }
}
