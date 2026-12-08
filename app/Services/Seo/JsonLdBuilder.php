<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Cms\ContentOverlay;
use App\Models\Faq;
use App\Models\MediaAsset;
use App\Models\Project;
use App\Models\Review;
use App\Models\Service;
use App\Models\ServiceArea;
use App\Models\TeamMember;
use App\Settings\BrandingSettings;
use App\Settings\ContactSettings;
use App\Settings\GeneralSettings;
use App\Settings\SeoSettings;
use App\Settings\SocialSettings;
use App\Support\SupportHours;
use Illuminate\Support\Str;

/**
 * 10.2: one JSON-LD @graph per page. Only facts that exist in the CMS are emitted: unset or empty
 * properties are omitted entirely (no invented data). Review / AggregateRating (M12) appear only for
 * publishable reviews the home reviews section shows (6.12); with none, the output is the Phase-1 graph.
 */
final class JsonLdBuilder
{
    /** @return list<array<string, mixed>> WebSite + Organization (every page) */
    public static function base(string $locale = 'en'): array
    {
        $general = app(GeneralSettings::class);
        $contact = app(ContactSettings::class);
        $branding = app(BrandingSettings::class);
        $seo = app(SeoSettings::class);
        $home = SeoResolver::absolute('/');

        $logo = self::asset($branding->logo_asset_id);
        $image = self::asset($seo->default_og_asset_id ?? $branding->og_default_asset_id);
        $phone = collect($contact->phones)->first(fn ($p): bool => (bool) ($p['show_on_site'] ?? false) && filled($p['number_e164'] ?? null));
        $email = collect($contact->emails)->first(fn ($e): bool => (bool) ($e['show_on_site'] ?? false) && filled($e['address'] ?? null));
        $people = self::people($home, $locale);

        $org = [
            '@type' => $seo->organization_schema_type ?: 'GeneralContractor',
            '@id' => $home.'#org',
            'name' => $general->company_name,
            'alternateName' => $general->short_name !== $general->company_name ? $general->short_name : null,
            'url' => $home,
            'logo' => $logo !== null ? url($logo->url()) : null,
            'image' => $image !== null ? url($image->url()) : null,
            'description' => $general->description,
            'areaServed' => self::areaServed(),
            'address' => self::addresses($general),
            'telephone' => $phone['number_e164'] ?? null,
            'email' => $email['address'] ?? null,
            'contactPoint' => self::contactPoints($contact),
            'sameAs' => array_values(array_filter(app(SocialSettings::class)->toArray(), fn ($v): bool => is_string($v) && $v !== '')),
            'openingHoursSpecification' => self::openingHours($contact),
            'geo' => $general->latitude !== null && $general->longitude !== null
                ? ['@type' => 'GeoCoordinates', 'latitude' => $general->latitude, 'longitude' => $general->longitude]
                : null,
            'founder' => $people['founder'] !== null ? ['@id' => $people['founder']] : null,
            'employee' => array_map(fn (array $p): array => ['@id' => $p['@id']], $people['nodes']),
        ];

        return [
            ['@type' => 'WebSite', '@id' => $home.'#website', 'name' => $general->company_name, 'url' => $home, 'inLanguage' => $locale, 'publisher' => ['@id' => $home.'#org']],
            $org,
            ...$people['nodes'],
        ];
    }

    /**
     * Opening hours from Settings → Contact & hours. 24/7 (all seven days 00:00–23:59, owner-provided
     * 2026-12-08) is compressed into one specification; otherwise one entry per open day.
     *
     * @return list<array<string, mixed>>
     */
    private static function openingHours(ContactSettings $contact): array
    {
        if (SupportHours::isAlwaysOpen($contact)) {
            return [self::alwaysOpen()];
        }

        return collect($contact->business_hours)
            ->reject(fn ($h): bool => ! is_array($h) || (bool) ($h['closed'] ?? false) || blank($h['open'] ?? null) || blank($h['close'] ?? null))
            ->map(fn (array $h): array => [
                '@type' => 'OpeningHoursSpecification',
                'dayOfWeek' => SupportHours::DAYS[$h['day'] ?? ''] ?? null,
                'opens' => $h['open'],
                'closes' => $h['close'],
            ])->values()->all();
    }

    /** @return array<string, mixed> one OpeningHoursSpecification covering the whole week, round the clock */
    private static function alwaysOpen(): array
    {
        return ['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => array_values(SupportHours::DAYS), 'opens' => '00:00', 'closes' => '23:59'];
    }

    /**
     * One ContactPoint per public phone (show_on_site), plus the WhatsApp number when it is not one of
     * them. Nothing without a number.
     *
     * @return list<array<string, mixed>>
     */
    private static function contactPoints(ContactSettings $contact): array
    {
        $hours = SupportHours::isAlwaysOpen($contact) ? self::alwaysOpen() : null;
        $point = fn (string $number, ?string $name, string $type): array => [
            '@type' => 'ContactPoint',
            'telephone' => $number,
            'contactType' => $type,
            'name' => $name,
            'areaServed' => 'PK',
            'availableLanguage' => ['English', 'Urdu'],
            'hoursAvailable' => $hours,
        ];

        $points = [];
        foreach ((array) $contact->phones as $row) {
            $number = is_array($row) ? trim((string) ($row['number_e164'] ?? '')) : '';
            if ($number === '' || ! (bool) ($row['show_on_site'] ?? false) || isset($points[$number])) {
                continue;
            }
            $label = trim((string) ($row['label'] ?? ''));
            $type = preg_match('/sales|quot|estimat/i', $label) === 1 ? 'sales' : 'customer service';
            $points[$number] = $point($number, $label !== '' ? $label : null, $type);
        }

        $whatsapp = trim((string) $contact->whatsapp_number_e164);
        if ($whatsapp !== '' && ! isset($points[$whatsapp])) {
            $points[$whatsapp] = $point($whatsapp, 'WhatsApp', 'customer service');
        }

        return array_values($points);
    }

    /**
     * Leadership team as Person nodes: published, show_on_site members only (never drafts, also in a
     * preview). The founder is the Chief Executive, else the first member in sort order.
     *
     * @return array{nodes: list<array<string, mixed>>, founder: ?string}
     */
    private static function people(string $home, string $locale): array
    {
        $members = ContentOverlay::none()->items(TeamMember::class, fn ($q) => $q->where('show_on_site', true)->with('photo.media')->ordered());

        $nodes = [];
        $founder = null;
        foreach ($members as $member) {
            $name = trim((string) $member->name);
            if ($name === '') {
                continue;
            }
            $id = $home.'#person-'.Str::slug($name);
            $role = trim((string) $member->getTranslation('role_title', $locale));
            $photo = $member->photo?->url() ?? '';

            $nodes[$id] = [
                '@type' => 'Person',
                '@id' => $id,
                'name' => $name,
                'jobTitle' => $role !== '' ? $role : null,
                'image' => $photo !== '' ? url($photo) : null,
                'telephone' => filled($member->phone_e164) ? trim((string) $member->phone_e164) : null,
                'worksFor' => ['@id' => $home.'#org'],
            ];
            if ($founder === null && stripos($role, 'Chief Executive') !== false) {
                $founder = $id;
            }
        }

        return ['nodes' => array_values($nodes), 'founder' => $founder ?? array_key_first($nodes)];
    }

    /**
     * Home: base + WebPage + FAQPage (home FAQs) + Service × active service + BreadcrumbList.
     *
     * @param  iterable<Service>  $services
     * @param  iterable<Faq>  $faqs
     * @param  iterable<Review>  $reviews  publishable reviews shown on the page
     * @param  array{title: string, description: string, canonical: string}  $meta
     */
    public static function home(iterable $services, iterable $faqs, array $meta, string $locale = 'en', iterable $reviews = []): array
    {
        $home = SeoResolver::absolute('/');
        $graph = self::base($locale);

        // M12 (track H, 6.12): Review nodes only for publishable reviews shown on the page; AggregateRating
        // only with at least 5 publishable rated reviews. Nothing is ever invented.
        $reviewNodes = self::reviews($reviews, $home, $locale);
        if ($reviewNodes['aggregate'] !== null) {
            $graph[1]['aggregateRating'] = $reviewNodes['aggregate'];
        }
        // seo_meta.schema_type / schema_extra (10.1) override / merge into the page node.
        $graph[] = array_merge([
            '@type' => $meta['schema_type'] ?? null ?: 'WebPage', '@id' => $home.'#webpage', 'url' => $meta['canonical'], 'name' => $meta['title'],
            'description' => $meta['description'], 'inLanguage' => $locale,
            'isPartOf' => ['@id' => $home.'#website'], 'about' => ['@id' => $home.'#org'], 'breadcrumb' => ['@id' => $home.'#breadcrumb'],
        ], $meta['schema_extra'] ?? []);

        $questions = collect($faqs)->map(fn (Faq $f): array => [
            '@type' => 'Question',
            'name' => (string) $f->getTranslation('question', $locale),
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => self::text((string) $f->getTranslation('answer', $locale))],
        ])->values()->all();
        if ($questions !== []) {
            $graph[] = ['@type' => 'FAQPage', '@id' => $home.'#faq', 'mainEntity' => $questions];
        }

        foreach ($services as $service) {
            $graph[] = self::service($service, $locale);
        }

        foreach ($reviewNodes['nodes'] as $node) {
            $graph[] = $node;
        }

        $graph[] = self::breadcrumbs([['Home', $home]], $home.'#breadcrumb');

        return self::document($graph);
    }

    /** Service page: base + Service + BreadcrumbList (Home › Service). */
    public static function servicePage(Service $service, string $locale = 'en'): array
    {
        $home = SeoResolver::absolute('/');
        $url = SeoResolver::absolute((string) $service->publicPath());

        return self::document([...self::base($locale), self::service($service, $locale) + ['url' => $url],
            self::breadcrumbs([['Home', $home], [(string) ($service->seoMeta?->breadcrumb_label ?: $service->getTranslation('name', $locale)), $url]])]);
    }

    /** Project page: base + CreativeWork + BreadcrumbList. Sample projects get no structured data (10.2). */
    public static function projectPage(Project $project, string $locale = 'en'): ?array
    {
        if ($project->is_sample) {
            return null;
        }

        $home = SeoResolver::absolute('/');
        $url = SeoResolver::absolute((string) $project->publicPath());
        $cover = $project->cover;

        return self::document([...self::base($locale), [
            '@type' => 'CreativeWork',
            '@id' => $url.'#work',
            'name' => (string) $project->getTranslation('title', $locale),
            'url' => $url,
            'about' => $project->getTranslation('type_label', $locale) ?: null,
            'description' => self::text((string) ($project->getTranslation('summary', $locale) ?: $project->getTranslation('scope', $locale))),
            'locationCreated' => filled($project->city) ? ['@type' => 'Place', 'name' => trim(implode(', ', array_filter([$project->area_locality, $project->city])))] : null,
            'image' => $cover !== null ? url($cover->url()) : null,
            'creator' => ['@id' => $home.'#org'],
        ], self::breadcrumbs([['Home', $home], ['Projects', SeoResolver::absolute('/projects')], [(string) $project->getTranslation('title', $locale), $url]])]);
    }

    /**
     * Pages without their own schema (legal, project list, contact): base + WebPage. A ContactPage is
     * about the organization: its node points at the org (with its addresses, phones, contact points
     * and hours in the same graph) and gets a Home › Contact breadcrumb ($crumb: the page's short label).
     */
    public static function genericPage(array $meta, string $locale = 'en', ?string $crumb = null): array
    {
        $home = SeoResolver::absolute('/');
        $type = $meta['schema_type'] ?? null ?: 'WebPage';
        $contact = $type === 'ContactPage';
        $url = (string) $meta['canonical'];

        $node = [
            '@type' => $type, 'url' => $meta['canonical'], 'name' => $meta['title'], 'inLanguage' => $locale,
            'isPartOf' => ['@id' => $home.'#website'],
        ];
        if ($contact) {
            $node = ['@id' => $url.'#webpage', ...$node,
                'description' => $meta['description'] ?? null,
                'about' => ['@id' => $home.'#org'],
                'mainEntity' => ['@id' => $home.'#org'],
                'breadcrumb' => ['@id' => $url.'#breadcrumb'],
            ];
        }

        $graph = [...self::base($locale), array_merge($node, $meta['schema_extra'] ?? [])];
        if ($contact) {
            $graph[] = self::breadcrumbs([['Home', $home], [filled($crumb) ? (string) $crumb : (string) $meta['title'], $url]], $url.'#breadcrumb');
        }

        return self::document($graph);
    }

    /** @return array<string, mixed> */
    private static function service(Service $service, string $locale): array
    {
        $home = SeoResolver::absolute('/');
        $scope = array_values(array_filter((array) $service->getTranslation('scope_items', $locale)));
        $description = trim((string) $service->getTranslation('short_description', $locale).($scope !== [] ? ' Scope: '.implode(', ', $scope).'.' : ''));

        return [
            '@type' => 'Service',
            '@id' => $home.'#service-'.$service->slug,
            'name' => (string) $service->getTranslation('name', $locale),
            'serviceType' => (string) $service->getTranslation('name', $locale),
            'description' => $description,
            'provider' => ['@id' => $home.'#org'],
            'areaServed' => self::areaServed(),
        ];
    }

    /** Reviews need at least this many publishable rated reviews before AggregateRating is emitted (6.12). */
    public const AGGREGATE_MIN_REVIEWS = 5;

    /**
     * @param  iterable<Review>  $reviews
     * @return array{nodes: list<array<string, mixed>>, aggregate: ?array<string, mixed>}
     */
    public static function reviews(iterable $reviews, string $home, string $locale = 'en'): array
    {
        $nodes = [];
        $ratings = [];
        foreach ($reviews as $review) {
            if (! $review instanceof Review || ! $review->isPublishable()) {
                continue; // defence in depth: the caller passes publishable() rows only
            }

            $nodes[] = [
                '@type' => 'Review',
                '@id' => $home.'#review-'.$review->id,
                'itemReviewed' => ['@id' => $home.'#org'],
                'author' => ['@type' => 'Person', 'name' => $review->display_name],
                'reviewBody' => self::text($review->text($locale)),
                'datePublished' => $review->approved_at?->toDateString(),
                'reviewRating' => $review->rating !== null ? ['@type' => 'Rating', 'ratingValue' => $review->rating, 'bestRating' => 5, 'worstRating' => 1] : null,
            ];
            if ($review->rating !== null) {
                $ratings[] = (int) $review->rating;
            }
        }

        $aggregate = count($ratings) >= self::AGGREGATE_MIN_REVIEWS ? [
            '@type' => 'AggregateRating',
            'ratingValue' => round(array_sum($ratings) / count($ratings), 1),
            'reviewCount' => count($ratings),
            'bestRating' => 5,
            'worstRating' => 1,
        ] : null;

        return ['nodes' => $nodes, 'aggregate' => $aggregate];
    }

    /** @param list<array{0: string, 1: string}> $items */
    private static function breadcrumbs(array $items, ?string $id = null): array
    {
        return [
            '@type' => 'BreadcrumbList',
            '@id' => $id,
            'itemListElement' => array_map(fn (array $item, int $i): array => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $item[0], 'item' => $item[1]], $items, array_keys($items)),
        ];
    }

    /**
     * PostalAddress of the office, or a list of them when there are several offices (Settings → General →
     * offices). Null while no address is set: never invented.
     *
     * @return array<string, mixed>|list<array<string, mixed>>|null
     */
    private static function addresses(GeneralSettings $general): ?array
    {
        $postal = fn (string $street): array => [
            '@type' => 'PostalAddress',
            'streetAddress' => $street,
            'addressLocality' => $general->city,
            'addressRegion' => $general->province,
            'postalCode' => $general->postal_code,
            'addressCountry' => $general->country,
        ];

        $offices = array_values(array_filter((array) ($general->offices ?? []), fn ($o): bool => is_array($o) && filled($o['address'] ?? null)));
        if ($offices !== []) {
            $list = array_map(fn (array $o): array => $postal(trim((string) $o['address'])), $offices);

            return count($list) === 1 ? $list[0] : $list;
        }

        return $general->address_lines === [] ? null : $postal(implode(', ', array_filter($general->address_lines)));
    }

    /** @return list<array<string, string>> cities with status base/served (published) */
    private static function areaServed(): array
    {
        return ServiceArea::query()->published()->whereIn('area_status', ['base', 'served'])->ordered()->get()
            ->map(fn (ServiceArea $a): array => ['@type' => 'City', 'name' => $a->city])->values()->all();
    }

    /** @param list<array<string, mixed>> $graph */
    private static function document(array $graph): array
    {
        return ['@context' => 'https://schema.org', '@graph' => array_values(array_map(fn (array $node): array => self::clean($node), $graph))];
    }

    /** Removes null, '' and [] values recursively (10.2: omit unset properties entirely). */
    public static function clean(array $node): array
    {
        $out = [];
        foreach ($node as $key => $value) {
            if (is_array($value)) {
                $value = self::clean($value);
            }
            if ($value === null || $value === '' || $value === []) {
                continue;
            }
            $out[$key] = $value;
        }

        return array_is_list($node) ? array_values($out) : $out;
    }

    private static function text(string $html): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }

    private static function asset(mixed $id): ?MediaAsset
    {
        return is_numeric($id) ? MediaAsset::query()->with('media')->find((int) $id) : null;
    }

    /** @param array<string, mixed>|null $doc */
    public static function script(?array $doc): string
    {
        if ($doc === null) {
            return '';
        }

        return '<script type="application/ld+json">'.json_encode($doc, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP).'</script>';
    }
}
