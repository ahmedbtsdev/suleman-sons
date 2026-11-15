<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Models\Faq;
use App\Models\MediaAsset;
use App\Models\Project;
use App\Models\Review;
use App\Models\Service;
use App\Models\ServiceArea;
use App\Settings\BrandingSettings;
use App\Settings\ContactSettings;
use App\Settings\GeneralSettings;
use App\Settings\SeoSettings;
use App\Settings\SocialSettings;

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
        $hours = collect($contact->business_hours)->reject(fn ($h): bool => (bool) ($h['closed'] ?? false) || blank($h['open'] ?? null) || blank($h['close'] ?? null));
        $days = ['mon' => 'Monday', 'tue' => 'Tuesday', 'wed' => 'Wednesday', 'thu' => 'Thursday', 'fri' => 'Friday', 'sat' => 'Saturday', 'sun' => 'Sunday'];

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
            'address' => $general->address_lines === [] ? null : [
                '@type' => 'PostalAddress',
                'streetAddress' => implode(', ', array_filter($general->address_lines)),
                'addressLocality' => $general->city,
                'addressRegion' => $general->province,
                'postalCode' => $general->postal_code,
                'addressCountry' => $general->country,
            ],
            'telephone' => $phone['number_e164'] ?? null,
            'email' => $email['address'] ?? null,
            'sameAs' => array_values(array_filter(app(SocialSettings::class)->toArray(), fn ($v): bool => is_string($v) && $v !== '')),
            'openingHoursSpecification' => $hours->map(fn ($h): array => [
                '@type' => 'OpeningHoursSpecification',
                'dayOfWeek' => $days[$h['day'] ?? ''] ?? null,
                'opens' => $h['open'],
                'closes' => $h['close'],
            ])->values()->all(),
            'geo' => $general->latitude !== null && $general->longitude !== null
                ? ['@type' => 'GeoCoordinates', 'latitude' => $general->latitude, 'longitude' => $general->longitude]
                : null,
        ];

        return [
            ['@type' => 'WebSite', '@id' => $home.'#website', 'name' => $general->company_name, 'url' => $home, 'inLanguage' => $locale, 'publisher' => ['@id' => $home.'#org']],
            $org,
        ];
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

    /** Pages without their own schema (legal, project list): base + WebPage. */
    public static function genericPage(array $meta, string $locale = 'en'): array
    {
        $home = SeoResolver::absolute('/');

        return self::document([...self::base($locale), array_merge([
            '@type' => $meta['schema_type'] ?? null ?: 'WebPage', 'url' => $meta['canonical'], 'name' => $meta['title'], 'inLanguage' => $locale,
            'isPartOf' => ['@id' => $home.'#website'],
        ], $meta['schema_extra'] ?? [])]);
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
