<?php

declare(strict_types=1);

namespace App\Services\Dashboard;

use App\Enums\ContentStatus;
use App\Enums\RateVersionStatus;
use App\Models\EmailLog;
use App\Models\MaterialPrice;
use App\Models\Page;
use App\Models\Project;
use App\Models\RateVersion;
use App\Services\Leads\LeadRouter;
use App\Settings\ContactSettings;
use App\Settings\EstimatorSettings;
use App\Settings\LeadSettings;
use App\Settings\NotificationSettings;
use App\Settings\SeoSettings;
use Illuminate\Support\Facades\Route;
use Throwable;

/**
 * Launch checklist (BACKEND-PLAN 11 + 13.4 + 16.4).
 *
 * Blocking items (red) keep the site "not launched": the 13.4 enquiry destination rule (API reachable,
 * staff lead alerts + SMTP test passed, a public WhatsApp or email), verified rates or hidden prices,
 * published legal pages and a recent backup. Non-blocking items (amber) are client-dependent or optional.
 * `allow_indexing` itself is listed but never blocks (it is what the checklist unlocks).
 */
final class LaunchChecklist
{
    public const SMTP_TEST_TEMPLATE = 'mail_settings_test';

    /**
     * @return list<array{key: string, label: string, ok: bool, blocking: bool, detail: string}>
     */
    public function items(): array
    {
        $contact = $this->settings(ContactSettings::class);
        $seo = $this->settings(SeoSettings::class);
        $lead = $this->settings(LeadSettings::class);
        $estimator = $this->settings(EstimatorSettings::class);

        $publicContact = $contact !== null && (filled($contact->whatsapp_number_e164) || filled($contact->enquiry_inbox) || array_filter((array) $contact->emails) !== []);

        $smtpOk = EmailLog::query()->where('template_key', self::SMTP_TEST_TEMPLATE)->latest('sent_at')->latest('id')->value('status') === 'sent';
        $recipients = $this->leadRecipientCount();

        $active = RateVersion::query()->where('status', RateVersionStatus::Active->value)->orderByDesc('effective_from')->first();
        $ratesVerified = $active !== null && (bool) $active->is_verified;
        $showPrices = $estimator !== null && $estimator->show_prices;

        $legal = Page::query()->whereIn('slug', ['privacy', 'terms'])->where('status', ContentStatus::Published->value)->count();
        $samples = Project::query()->where('is_sample', true)->count();
        $placeholders = $this->placeholderCount();
        $backupAge = SystemHealth::newestBackupAgeHours();
        $indexing = $seo !== null && $seo->allow_indexing;
        $captcha = $lead === null ? 'none' : $lead->captcha_provider;

        return [
            $this->item('api', 'Enquiry API reachable', Route::has('api.v1.enquiries.store'), true,
                'POST /api/v1/enquiries is registered.'),
            $this->item('contact', 'WhatsApp or enquiry email set', $publicContact, true,
                $publicContact ? 'Offline fallback is available.' : 'Add a WhatsApp number or an enquiry email in Settings → Contact.'),
            $this->item('lead_alerts', 'Staff receive lead alerts', $recipients > 0, true,
                $recipients > 0 ? "{$recipients} recipient(s)." : 'No active admin, sales user (accepting leads) or extra lead email.'),
            $this->item('smtp', 'SMTP tested OK', $smtpOk, true,
                $smtpOk ? 'The last test email was sent.' : 'Send a test email in Settings → Mail.'),
            $this->item('rates', 'Rate version verified (or prices hidden)', $ratesVerified || ! $showPrices, true,
                $ratesVerified ? 'Active rates are client-verified.' : ($showPrices ? 'Prices are shown with unverified rates.' : 'PLACEHOLDER rates; prices stay hidden until verified.')),
            $this->item('legal', 'Privacy and terms published', $legal === 2, true,
                $legal === 2 ? 'Both pages are live.' : 'The legal pages are still drafts (client to provide the text).'),
            $this->item('backups', 'Backup ran in the last 24 h', $backupAge !== null && $backupAge < 24, true,
                $backupAge === null ? 'No backup found yet.' : 'Newest backup is '.$backupAge.' h old.'),
            $this->item('samples', 'Sample projects remaining', $samples === 0, false,
                $samples === 0 ? 'No sample projects.' : "{$samples} sample project(s) with stock photos; replace them with real projects."),
            $this->item('placeholders', 'PLACEHOLDER values remaining', $placeholders === 0, false,
                $placeholders === 0 ? 'None.' : "{$placeholders} PLACEHOLDER value(s) (rates, material prices, legal text)."),
            $this->item('indexing', 'Indexing allowed', $indexing, false,
                $indexing ? 'Search engines may index the site.' : 'noindex until the checklist is green.'),
            $this->item('captcha', 'Captcha configured (optional)', $captcha !== 'none', false,
                $captcha === 'none' ? 'Honeypot and rate limits only.' : 'Provider: '.$captcha.'.'),
            $this->item('gsc', 'Search Console verification set', filled($seo?->google_site_verification), false,
                filled($seo?->google_site_verification) ? 'Verification meta is output.' : 'Add the GSC token in Settings → SEO.'),
        ];
    }

    /** @return list<array{key: string, label: string, ok: bool, blocking: bool, detail: string}> the red items */
    public function blockers(): array
    {
        return array_values(array_filter($this->items(), fn (array $i): bool => $i['blocking'] && ! $i['ok']));
    }

    public function isGreen(): bool
    {
        return $this->blockers() === [];
    }

    /** 16.4: placeholder rate versions in use, placeholder material prices and PLACEHOLDER text in pages. */
    public function placeholderCount(): int
    {
        return RateVersion::query()->where('is_placeholder', true)->where('status', '!=', RateVersionStatus::Archived->value)->count()
            + MaterialPrice::query()->where('is_placeholder', true)->count()
            + Page::query()->where('body', 'like', '%PLACEHOLDER:%')->count();
    }

    private function leadRecipientCount(): int
    {
        $extra = 0;
        try {
            $extra = count(array_filter((array) app(NotificationSettings::class)->extra_lead_emails));
        } catch (Throwable) {
        }

        return app(LeadRouter::class)->leadRecipients()->count() + $extra;
    }

    /** @return array{key: string, label: string, ok: bool, blocking: bool, detail: string} */
    private function item(string $key, string $label, bool $ok, bool $blocking, string $detail): array
    {
        return compact('key', 'label', 'ok', 'blocking', 'detail');
    }

    /**
     * @template T of object
     *
     * @param  class-string<T>  $class
     * @return T|null
     */
    private function settings(string $class): ?object
    {
        try {
            return app($class);
        } catch (Throwable) {
            return null;
        }
    }
}
