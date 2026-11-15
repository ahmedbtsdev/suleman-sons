<?php

declare(strict_types=1);

namespace App\Cms\Api;

use App\Cms\ContentOverlay;
use App\Cms\HomeViewModel;
use App\Cms\SectionTypeRegistry;
use App\Models\Commitment;
use App\Models\ConstructionStage;
use App\Models\Faq;
use App\Models\JourneyChapter;
use App\Models\MaterialGuide;
use App\Models\MediaAsset;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Models\ProcessStep;
use App\Models\Project;
use App\Models\Review;
use App\Models\Service;
use App\Models\ServiceArea;
use App\Services\Content\ContentVersion;
use App\Settings\LeadSettings;
use App\Settings\SocialSettings;
use App\Support\HtmlSanitizer;
use App\Support\PricesVisibility;
use Illuminate\Support\Collection;

/**
 * JSON bodies of the public content API (12.2 / 12.6), built from track A's HomeViewModel and the
 * published content models. Published content only; no internal ids of leads or estimates.
 */
final class SitePayload
{
    /** @return array<string, mixed> GET /site */
    public static function site(string $locale): array
    {
        $vm = new HomeViewModel(ContentOverlay::none(), $locale);
        $lead = app(LeadSettings::class);
        $social = app(SocialSettings::class);

        $sections = [];
        foreach ($vm->sections as $anchor => $section) {
            $type = SectionTypeRegistry::get($section['row']->type);
            $sections[$section['row']->key ?? $anchor] = ['anchor' => $anchor, 'visible' => true, 'sheet' => $section['sheet']]
                + $type::toApi($section['c'], $locale);
        }

        return [
            'content_version' => ContentVersion::current(),
            'locale' => $locale,
            'company' => [
                'name' => $vm->general->company_name,
                'short_name' => $vm->general->short_name,
                'city' => $vm->general->city,
                'province' => $vm->general->province,
                'description' => $vm->general->description,
                'phones' => array_values(array_filter($vm->contact->phones, fn ($p): bool => (bool) ($p['show_on_site'] ?? false))),
                'whatsapp' => $vm->contact->whatsapp_number_e164 ?: null,
                'emails' => array_values(array_filter($vm->contact->emails, fn ($e): bool => (bool) ($e['show_on_site'] ?? false))),
                'address_lines' => $vm->general->address_lines,
                'business_hours' => $vm->contact->business_hours,
                'social' => (object) array_filter($social->toArray()),
            ],
            'branding' => [
                'logo' => self::media($vm->logo, $vm->general->company_name),
                'favicon' => ($vm->asset($vm->branding->favicon_asset_id) ?? $vm->logo)?->url(),
                'colors' => (array) $vm->branding->colors,
            ],
            'navigation' => self::navigation($vm),
            'sections' => $sections,
            'services' => $vm->services->map(fn (Service $s): array => self::service($s, $vm))->values()->all(),
            'stages' => ContentOverlay::none()->items(ConstructionStage::class, fn ($q) => $q->orderBy('sort'))
                ->map(fn (ConstructionStage $s): array => ['key' => $s->key, 'name' => (string) $s->getTranslation('name', $locale), 'sort' => (int) $s->sort])->values()->all(),
            'journey' => collect($vm->chapters)->map(fn (JourneyChapter $c): array => [
                'key' => $c->key,
                'nav_label' => $c->getTranslation('nav_label', $locale),
                'label' => $c->getTranslation('label', $locale),
                'title' => $c->getTranslation('title', $locale),
                'body' => $c->getTranslation('body', $locale),
                'image' => self::media($vm->asset($c->media_asset_id), $c->getTranslation('media_alt_override', $locale)),
            ])->values()->all(),
            'process' => $vm->steps->map(fn (ProcessStep $p): array => [
                'number' => $p->number_label, 'name' => $p->getTranslation('name', $locale), 'text' => $p->getTranslation('text', $locale),
            ])->values()->all(),
            'projects' => $vm->projects->map(fn (Project $p): array => self::project($p, $locale))->values()->all(),
            'materials' => $vm->materials->map(fn (MaterialGuide $m): array => self::guide($m, $locale))->values()->all(),
            'faqs' => collect($vm->faqColumns)->flatMap(fn (Collection $faqs, int $col) => $faqs->map(fn (Faq $f): array => self::faq($f, $locale) + ['column' => $col]))->values()->all(),
            'commitments' => $vm->commitments->map(fn (Commitment $c): array => [
                'title' => $c->getTranslation('title', $locale), 'quote' => $c->getTranslation('quote', $locale), 'signature' => $c->getTranslation('signature', $locale),
            ])->values()->all(),
            // M12 (track H): publishable reviews only (6.12); [] and "commitments" until real approved reviews exist.
            'reviews' => $vm->reviews->map(fn (Review $r): array => $r->toPublicArray($locale))->values()->all(),
            'reviews_mode' => $vm->reviewsMode,
            'service_areas' => $vm->areas->map(fn (ServiceArea $a): array => [
                'city' => $a->city, 'region' => $a->region, 'status' => $a->area_status, 'note' => $a->getTranslation('note', $locale) ?: null,
            ])->values()->all(),
            'assistant' => $vm->assistant,
            'estimator' => [
                'config_endpoint' => url('/api/v1/estimator/config'),
                'calculate_endpoint' => url('/api/v1/estimator/calculate'),
                'prices_visible' => PricesVisibility::visible(),
            ],
            'forms' => [
                'enquiry_endpoint' => url('/api/v1/enquiries'),
                'callback_endpoint' => url('/api/v1/callbacks'),
                'captcha' => [
                    'provider' => $lead->captcha_provider,
                    'site_key' => match ($lead->captcha_provider) {
                        'turnstile' => $lead->turnstile_site_key ?: null,
                        'recaptcha_v3' => $lead->recaptcha_site_key ?: null,
                        default => null,
                    },
                ],
                'honeypot_field' => 'company_website',
                'whatsapp_fallback' => $vm->contact->whatsapp_number_e164 ?: null,
                'email_fallback' => $vm->contact->enquiry_inbox ?: null,
                // 13.4: kept from today; no offline fallback configured yet.
                'launch_blocked' => blank($vm->contact->whatsapp_number_e164) && blank($vm->contact->enquiry_inbox),
            ],
        ];
    }

    /** @return array<string, mixed> */
    public static function service(Service $s, ?HomeViewModel $vm = null, ?string $locale = null): array
    {
        $locale ??= app()->getLocale();
        $media = $vm?->asset($s->media_asset_id) ?? ($s->media_asset_id ? MediaAsset::query()->with('media')->find($s->media_asset_id) : null);
        $inset = $vm?->asset($s->inset_media_asset_id) ?? ($s->inset_media_asset_id ? MediaAsset::query()->with('media')->find($s->inset_media_asset_id) : null);

        return [
            'slug' => $s->slug,
            'number' => $s->number_label,
            'name' => $s->getTranslation('name', $locale),
            'description' => $s->getTranslation('short_description', $locale),
            'scope' => array_values((array) $s->getTranslation('scope_items', $locale)),
            'body_html' => filled($s->getTranslation('body', $locale)) ? HtmlSanitizer::clean((string) $s->getTranslation('body', $locale)) : null,
            'enquiry_type' => $s->enquiry_type,
            'enquire_label' => $s->enquireLabel(),
            'image' => self::media($media, $s->getTranslation('media_alt_override', $locale)),
            'inset_image' => self::media($inset, $s->getTranslation('inset_alt_override', $locale)),
            'drawing' => $s->drawing_key,
        ];
    }

    /** @return array<string, mixed> */
    public static function project(Project $p, ?string $locale = null, bool $detail = false): array
    {
        $locale ??= app()->getLocale();
        $p->loadMissing(['category', 'cover.media']);
        $out = [
            'slug' => $p->slug,
            'title' => $p->getTranslation('title', $locale),
            'category' => $p->category?->getTranslation('name', $locale),
            'type' => $p->getTranslation('type_label', $locale),
            'scope' => $p->getTranslation('scope', $locale) ?: null,
            'is_sample' => (bool) $p->is_sample,
            'cover' => self::media($p->cover, $p->getTranslation('cover_alt_override', $locale)),
        ];

        if ($detail) {
            $out['summary'] = $p->getTranslation('summary', $locale) ?: null;
            $out['body_html'] = filled($p->getTranslation('body', $locale)) ? HtmlSanitizer::clean((string) $p->getTranslation('body', $locale)) : null;
            $out['gallery'] = $p->gallery->map(fn ($item): ?array => self::media($item->asset, $item->getTranslation('alt_override', $locale)))->filter()->values()->all();
        }

        return $out;
    }

    /** @return array<string, mixed> */
    public static function guide(MaterialGuide $m, ?string $locale = null, bool $detail = false): array
    {
        $locale ??= app()->getLocale();
        $out = [
            'slug' => $m->slug,
            'kind' => $m->kind,
            'number' => $m->number_label,
            'name' => $m->getTranslation('name', $locale),
            'summary' => $m->getTranslation('summary', $locale) ?: null,
            'image' => self::media($m->media_asset_id ? MediaAsset::query()->with('media')->find($m->media_asset_id) : null, $m->getTranslation('media_alt_override', $locale)),
        ];

        if ($detail) {
            $out['body_html'] = filled($m->getTranslation('body', $locale)) ? HtmlSanitizer::clean((string) $m->getTranslation('body', $locale)) : null;
            $out['comparison'] = $m->comparison;
        }

        return $out;
    }

    /** @return array<string, mixed> */
    public static function faq(Faq $f, ?string $locale = null): array
    {
        $locale ??= app()->getLocale();

        return [
            'number' => $f->number_label,
            'question' => $f->getTranslation('question', $locale),
            'answer_html' => HtmlSanitizer::clean((string) $f->getTranslation('answer', $locale)),
            'group' => $f->group,
        ];
    }

    /** @return array<string, mixed> */
    public static function page(Page $p, ?string $locale = null): array
    {
        $locale ??= app()->getLocale();

        return [
            'slug' => $p->slug,
            'title' => $p->getTranslation('title', $locale),
            'template' => $p->template,
            'body_html' => HtmlSanitizer::clean((string) $p->getTranslation('body', $locale)),
            'updated_at' => $p->updated_at?->toIso8601String(),
        ];
    }

    /** @return array<string, mixed>|null */
    public static function media(?MediaAsset $asset, ?string $altOverride = null): ?array
    {
        if ($asset === null) {
            return null;
        }

        return [
            'url' => $asset->url(),
            'srcset' => $asset->webpSrcset() ?: null,
            'alt' => $asset->altText(filled($altOverride) ? $altOverride : null),
            'width' => $asset->width,
            'height' => $asset->height,
        ];
    }

    /** @return array<string, mixed> */
    private static function navigation(HomeViewModel $vm): array
    {
        $link = fn (NavigationItem $i): array => array_filter([
            'label' => $i->getTranslation('label', $vm->locale),
            'href' => $vm->href($i),
            'mega' => $i->has_mega ? true : null,
            'service_index' => $i->link_type === 'service' ? $vm->serviceIndex($i->service_id) : null,
            'new_tab' => $i->opens_new_tab ? true : null,
        ], fn ($v) => $v !== null);
        $groups = fn (Collection $set): array => $set->map(fn (Collection $items, string $heading): array => ['heading' => $heading, 'links' => $items->map($link)->values()->all()])->values()->all();

        $header = $vm->nav['header'];

        return [
            'header' => $header->reject(fn (NavigationItem $i): bool => (bool) $i->is_button)->map($link)->values()->all(),
            'header_cta' => ($cta = $header->first(fn (NavigationItem $i): bool => (bool) $i->is_button)) ? $link($cta) : null,
            'mega' => $groups($vm->nav['mega']),
            'footer' => $groups($vm->nav['footer']),
            'legal' => $vm->nav['legal']->map($link)->values()->all(),
        ];
    }
}
