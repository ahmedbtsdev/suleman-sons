<?php

declare(strict_types=1);

use App\Settings\BrandingSettings;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * BACKEND-PLAN 9.1 / 14.8 step 27: every settings property with its default.
 * Contact, hours, address and social stay empty (client to provide). Nothing invented.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $m = $this->migrator;

        // general
        $m->add('general.company_name', 'Suleman Sons Contractors & Builders');
        $m->add('general.short_name', 'Suleman Sons');
        $m->add('general.legal_name', null);
        $m->add('general.tagline', null);
        $m->add('general.description', 'Suleman Sons Contractors & Builders plan, estimate, build, renovate and complete residential and commercial properties in Gujranwala, Punjab.');
        $m->add('general.founded_year', null);
        $m->add('general.registration_numbers', []);
        $m->add('general.city', 'Gujranwala');
        $m->add('general.province', 'Punjab');
        $m->add('general.country', 'PK');
        $m->add('general.address_lines', []);
        $m->add('general.postal_code', null);
        $m->add('general.latitude', null);
        $m->add('general.longitude', null);
        $m->add('general.map_embed_url', null);
        $m->add('general.google_maps_url', null);
        $m->add('general.google_business_profile_url', null);

        // contact (all empty: launch blocker, 13.4)
        $m->add('contact.phones', []);
        $m->add('contact.whatsapp_number_e164', null);
        $m->add('contact.whatsapp_default_message', 'Project enquiry for Suleman Sons');
        $m->add('contact.emails', []);
        $m->add('contact.enquiry_inbox', null);
        $m->add('contact.business_hours', []);
        $m->add('contact.hours_note', null);
        $m->add('contact.show_floating_whatsapp', false);

        // social
        foreach (['facebook', 'instagram', 'youtube', 'tiktok', 'linkedin', 'x'] as $network) {
            $m->add('social.'.$network, null);
        }

        // branding
        $m->add('branding.logo_asset_id', null);
        $m->add('branding.logo_light_asset_id', null);
        $m->add('branding.favicon_asset_id', null);
        $m->add('branding.apple_touch_icon_asset_id', null);
        $m->add('branding.og_default_asset_id', null);
        $m->add('branding.colors', BrandingSettings::DEFAULT_COLORS);
        $m->add('branding.font_family', 'Jost');
        $m->add('branding.font_weights', '300;400;500;600');

        // mail (9.2)
        $m->add('mail.use_admin_settings', false);
        $m->add('mail.mailer', 'smtp');
        $m->add('mail.host', null);
        $m->add('mail.port', 587);
        $m->add('mail.encryption', 'tls');
        $m->add('mail.username', null);
        $m->addEncrypted('mail.password', null);
        $m->add('mail.from_address', null);
        $m->add('mail.from_name', 'Suleman Sons Contractors & Builders');
        $m->add('mail.reply_to', null);
        $m->add('mail.timeout', 10);

        // notifications
        $m->add('notifications.extra_lead_emails', []);
        $m->add('notifications.daily_digest_enabled', true);
        $m->add('notifications.daily_digest_time', '08:30');
        $m->add('notifications.digest_recipients_roles', ['admin']);
        $m->add('notifications.notify_customer_on_enquiry', true);

        // analytics
        $m->add('analytics.ga4_measurement_id', null);
        $m->add('analytics.gtm_container_id', null);
        $m->add('analytics.meta_pixel_id', null);
        $m->add('analytics.clarity_project_id', null);
        $m->add('analytics.consent_mode', 'basic');
        $m->add('analytics.cookie_banner_text', 'We use cookies to understand how this site is used. Analytics only start after you accept.');

        // seo (10.1, 10.6)
        $m->add('seo.title_template', '{title} · Suleman Sons Contractors & Builders');
        $m->add('seo.default_meta_title', 'Suleman Sons Contractors & Builders · Gujranwala, Punjab');
        $m->add('seo.default_meta_description', 'Suleman Sons Contractors & Builders, Gujranwala, Punjab. Plan, estimate, build, renovate and complete residential and commercial property - from an empty plot to a place you call your own.');
        $m->add('seo.default_og_asset_id', null);
        $m->add('seo.robots_txt', "User-agent: *\nDisallow: /admin\nDisallow: /preview\nDisallow: /review/\nDisallow: /api/\nSitemap: {sitemap_url}");
        $m->add('seo.allow_indexing', false);
        $m->add('seo.google_site_verification', null);
        $m->add('seo.bing_site_verification', null);
        $m->add('seo.organization_schema_type', 'GeneralContractor');
        $m->add('seo.hreflang_enabled', false);
        $m->add('seo.x_default_locale', 'en');
        $m->add('seo.sitemap_extra_urls', []);

        // estimator (7.9: prices hidden)
        $m->add('estimator.show_prices', false);
        $m->add('estimator.max_floors', 4);
        $m->add('estimator.allow_custom_marla', true);
        $m->add('estimator.reference_marla_sqft', 225.0); // PLACEHOLDER: client to confirm
        $m->add('estimator.coverage_suggestion_pct', 100);
        $m->add('estimator.disclaimer_text', 'This is a preliminary estimate, subject to site inspection, drawings, material specifications and final project scope.');
        $m->add('estimator.request_quote_message', 'Your areas are ready. Rates depend on your drawings, materials and site, so our team prepares your cost estimate personally. Send your details and we will contact you.');
        $m->add('estimator.estimate_validity_days', 15); // PLACEHOLDER: client to verify
        $m->add('estimator.money_format', 'lakh');
        $m->add('estimator.email_pdf_enabled', true);
        $m->add('estimator.show_material_prices_publicly', false);
        $m->add('estimator.rounding_note_text', 'Lines are indicative; the total is rounded and includes contingency.');
        $m->add('estimator.show_rounding_note', false);

        // leads (8.8)
        $m->add('leads.assignment_mode', 'manual');
        $m->add('leads.last_assigned_user_id', null);
        $m->add('leads.duplicate_window_days', 30);
        $m->add('leads.captcha_provider', 'none');
        $m->add('leads.turnstile_site_key', null);
        $m->addEncrypted('leads.turnstile_secret', null);
        $m->add('leads.recaptcha_site_key', null);
        $m->addEncrypted('leads.recaptcha_secret', null);
        $m->add('leads.recaptcha_min_score', 0.5);
        $m->add('leads.spam_score_threshold', 5);
        $m->add('leads.blocked_phrases', []);
        $m->add('leads.blocked_emails', []);
        $m->add('leads.blocked_phones', []);
        $m->add('leads.retention_months_lost', null);
        $m->add('leads.min_form_seconds', 3);

        // quotations
        $m->add('quotations.default_validity_days', 15);
        $m->add('quotations.default_terms', 'PLACEHOLDER: client to write the quotation terms.');
        $m->add('quotations.bank_details', null);
        $m->add('quotations.signature_name', null);
        $m->add('quotations.show_logo', true);

        // maintenance (9.5)
        $m->add('maintenance.enabled', false);
        $m->add('maintenance.message', 'The site is being updated. Please check back shortly.');
        $m->add('maintenance.allowed_ips', []);
        $m->add('maintenance.retry_after_minutes', 60);

        // system
        $m->add('system.content_version', 1);
        $m->add('system.launch_checklist_dismissed', false);
    }
};
