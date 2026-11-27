<?php

declare(strict_types=1);

namespace App\Cms;

use App\Models\AssistantQuestion;
use App\Models\Commitment;
use App\Models\Faq;
use App\Models\JourneyChapter;
use App\Models\MaterialGuide;
use App\Models\MediaAsset;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Post;
use App\Models\ProcessStep;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\Review;
use App\Models\Service;
use App\Models\ServiceArea;
use App\Models\TeamMember;
use App\Services\Estimator\PublicEstimatorConfig;
use App\Settings\BrandingSettings;
use App\Settings\ContactSettings;
use App\Settings\GeneralSettings;
use App\Settings\SeoSettings;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as BaseCollection;
use Throwable;

/**
 * Everything the home page Blade views need (M5), loaded once per request. Published content only,
 * unless a ContentOverlay (preview) is given. Hidden sections are dropped together with every
 * nav/mega/footer anchor that points at them (13.1 step 5, NavigationFilter).
 */
final class HomeViewModel
{
    /** @var array<string, array{row: PageSection, c: array<string, mixed>, sheet: ?string}> */
    public array $sections = [];

    /** @var list<string> anchors of hidden (or missing) home sections */
    public array $hiddenAnchors = [];

    /** @var array<int, MediaAsset> */
    public array $assets = [];

    /** @var Collection<int, Service> */
    public Collection $services;

    /** @var array<string, JourneyChapter> */
    public array $chapters = [];

    /** @var Collection<int, ProcessStep> */
    public Collection $steps;

    /** @var Collection<int, ProjectCategory> */
    public Collection $categories;

    /** @var Collection<int, Project> */
    public Collection $projects;

    /** @var Collection<int, MaterialGuide> */
    public Collection $materials;

    /** @var Collection<int, Commitment> */
    public Collection $commitments;

    /** @var Collection<int, TeamMember> home "Our team" section (show_on_site, in order; the first is featured) */
    public Collection $team;

    /** @var Collection<int, Review> publishable reviews (6.12), empty until real approved reviews exist */
    public Collection $reviews;

    /** Resolved reviews section mode (commitments | reviews | both): falls back to commitments without publishable reviews. */
    public string $reviewsMode = 'commitments';

    /** @var array<int, BaseCollection<int, Faq>> column => faqs */
    public array $faqColumns = [];

    /** @var Collection<int, ServiceArea> */
    public Collection $areas;

    /** @var array<string, mixed> header/mega/footer/legal */
    public array $nav = [];

    public ?MediaAsset $logo = null;

    public GeneralSettings $general;

    public ContactSettings $contact;

    public BrandingSettings $branding;

    public SeoSettings $seo;

    public int $year;

    /** @var array<string, mixed> estimator options for the server-rendered tiles (M7, PublicEstimatorConfig 12.6) */
    public array $estimator = [];

    /** @var list<array<string, mixed>> assistant questions in the site.js `Q` shape (M7, 13.5) */
    public array $assistant = [];

    public function __construct(public readonly ContentOverlay $overlay, public readonly string $locale = 'en')
    {
        $this->year = (int) now()->format('Y');
        $this->general = app(GeneralSettings::class);
        $this->contact = app(ContactSettings::class);
        $this->branding = app(BrandingSettings::class);
        $this->seo = app(SeoSettings::class);

        $home = Page::query()->where('slug', 'home')->first();
        $rows = $home === null ? new Collection : $overlay->items(PageSection::class, fn ($q) => $q->where('page_id', $home->id)->orderBy('sort'));

        foreach (SectionTypeRegistry::HOME as [$anchor]) {
            $this->hiddenAnchors[$anchor] = $anchor;
        }

        foreach ($rows as $row) {
            if (! $row->is_visible) {
                continue;
            }

            unset($this->hiddenAnchors[$row->anchor_id]);
            $this->sections[$row->anchor_id] = [
                'row' => $row,
                'c' => $row->contentFor($locale),
                'sheet' => $row->sheet_label === null ? null : (string) $row->getTranslation('sheet_label', $locale),
            ];
        }
        $this->hiddenAnchors = array_values($this->hiddenAnchors);

        $this->services = $overlay->items(Service::class, fn ($q) => $q->ordered());
        $this->chapters = $overlay->items(JourneyChapter::class, fn ($q) => $q->ordered())->keyBy('key')->all();
        $this->steps = $overlay->items(ProcessStep::class, fn ($q) => $q->ordered());
        $this->categories = ProjectCategory::query()->active()->get();
        $this->projects = $overlay->items(Project::class, fn ($q) => $q->where('show_on_home', true)->with('category')->ordered());
        $this->materials = $overlay->items(MaterialGuide::class, fn ($q) => $q->ordered());
        $this->commitments = $overlay->items(Commitment::class, fn ($q) => $q->where('is_active', true)->ordered());
        $this->team = $overlay->items(TeamMember::class, fn ($q) => $q->where('show_on_site', true)->ordered());
        // M12 (track H): reviews section mode with the 6.12 fallback (never an empty block, never unverified reviews).
        $this->reviews = self::publishableReviews();
        $this->reviewsMode = self::resolveReviewsMode((string) ($this->c('customer-reviews')['mode'] ?? 'commitments'), $this->reviews->isNotEmpty());
        $faqs = $overlay->items(Faq::class, fn ($q) => $q->where('show_on_home', true)->ordered());
        $this->faqColumns = [1 => $faqs->where('column', 1)->values(), 2 => $faqs->where('column', '!=', 1)->values()];
        $this->areas = $overlay->items(ServiceArea::class, fn ($q) => $q->ordered());

        $this->loadAssets();
        $this->loadNavigation();

        $this->estimator = app(PublicEstimatorConfig::class)->build($locale);
        $this->assistant = $overlay->items(AssistantQuestion::class, fn ($q) => $q->where('is_active', true)->ordered())
            ->map(fn (AssistantQuestion $q): array => array_filter([
                'k' => $q->key,
                'label' => $q->label,
                'opt' => $q->is_optional ? true : null,
                'en' => $q->question_en,
                'ru' => $q->question_ru,
                'chips' => array_values(array_map(
                    fn (mixed $chip): string => (string) (is_array($chip) ? ($chip[$locale] ?? $chip['en'] ?? '') : $chip),
                    (array) ($q->chips ?? []),
                )),
            ], fn ($v) => $v !== null))->values()->all();
    }

    /** @return array<string, mixed>|null content of a visible section */
    public function c(string $anchor): ?array
    {
        return $this->sections[$anchor]['c'] ?? null;
    }

    public function sheet(string $anchor): string
    {
        return (string) ($this->sections[$anchor]['sheet'] ?? '');
    }

    public function visible(string $anchor): bool
    {
        return isset($this->sections[$anchor]);
    }

    /** @return Collection<int, Review> */
    public static function publishableReviews(): Collection
    {
        try {
            return Review::query()->publishable()->ordered()->get();
        } catch (Throwable) {
            return new Collection; // reviews table not migrated yet: behave as Phase 1
        }
    }

    /** 6.12: mode reviews/both with no publishable review falls back to commitments. */
    public static function resolveReviewsMode(string $mode, bool $hasReviews): string
    {
        $mode = in_array($mode, ['commitments', 'reviews', 'both'], true) ? $mode : 'commitments';

        return $hasReviews ? $mode : 'commitments';
    }

    /** @return Collection<int, Review> the reviews the visible reviews section shows (for the JSON-LD) */
    public function shownReviews(): Collection
    {
        return $this->visible('customer-reviews') && $this->reviewsMode !== 'commitments' ? $this->reviews : new Collection;
    }

    public function asset(mixed $id): ?MediaAsset
    {
        return is_numeric($id) ? ($this->assets[(int) $id] ?? null) : null;
    }

    /** 0-based position of a service in sort order (data-service). */
    public function serviceIndex(?int $serviceId): ?int
    {
        $i = $this->services->search(fn (Service $s): bool => $s->id === $serviceId);

        return $i === false ? null : (int) $i;
    }

    public function href(NavigationItem $item): string
    {
        return match ($item->link_type) {
            'page' => $item->page !== null ? url('/'.$item->page->slug) : '#',
            'url' => (string) $item->url,
            default => self::anchorHref((string) ($item->anchor ?? '#')),
        };
    }

    /**
     * A home-section anchor ("#faqs"). On inner pages (contact, legal, projects...) it points back to the
     * home page; on the home page, its preview and in the static export (no route) it stays a bare anchor.
     */
    public static function anchorHref(string $anchor): string
    {
        $route = request()->route()?->getName();
        if ($anchor === '#' || ! str_starts_with($anchor, '#') || $route === null || str_ends_with($route, 'site.home') || $route === 'preview.show' || str_starts_with($route, 'api.')) {
            return $anchor;
        }

        return url('/').'/'.$anchor;
    }

    public static function numberWord(int $n, bool $capitalise = false): string
    {
        $words = ['zero', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten', 'eleven', 'twelve',
            'thirteen', 'fourteen', 'fifteen', 'sixteen', 'seventeen', 'eighteen', 'nineteen', 'twenty'];
        $word = $words[$n] ?? (string) $n;

        return $capitalise ? ucfirst($word) : $word;
    }

    private function loadAssets(): void
    {
        $ids = [];
        array_walk_recursive($this->sections, function (mixed $v, mixed $k) use (&$ids): void {
            if (is_string($k) && (str_ends_with($k, 'media') || str_ends_with($k, '_image')) && is_numeric($v)) {
                $ids[] = (int) $v;
            }
        });

        foreach ([$this->services, $this->projects, $this->materials] as $set) {
            foreach ($set as $m) {
                foreach (['media_asset_id', 'inset_media_asset_id', 'cover_media_asset_id'] as $col) {
                    if (is_numeric($m->getAttribute($col))) {
                        $ids[] = (int) $m->getAttribute($col);
                    }
                }
            }
        }

        foreach ($this->team as $member) {
            if (is_numeric($member->photo_media_asset_id)) {
                $ids[] = (int) $member->photo_media_asset_id;
            }
        }

        foreach ($this->chapters as $ch) {
            if (is_numeric($ch->media_asset_id)) {
                $ids[] = (int) $ch->media_asset_id;
            }
        }

        if (is_numeric($this->branding->logo_asset_id)) {
            $ids[] = (int) $this->branding->logo_asset_id;
        }

        foreach ([$this->branding->og_default_asset_id, $this->seo->default_og_asset_id] as $og) {
            if (is_numeric($og)) {
                $ids[] = (int) $og;
            }
        }

        $this->assets = MediaAsset::query()->with('media')->whereIn('id', array_unique($ids))->get()->keyBy('id')->all();
        $this->logo = $this->asset($this->branding->logo_asset_id);
    }

    private function loadNavigation(): void
    {
        $items = $this->overlay->items(NavigationItem::class, fn ($q) => $q->where('is_active', true)->with(['page', 'service'])->ordered());

        $keep = function (NavigationItem $item): bool {
            // Track J (optional blog): a link to /blog stays hidden while no post is published.
            if ($item->link_type === 'url' && Post::hidesLink((string) $item->url)) {
                return false;
            }
            if ($item->link_type === 'service' && $item->service_id !== null && $this->serviceIndex($item->service_id) === null) {
                return false;
            }

            $anchor = ltrim((string) $item->anchor, '#');

            return ! in_array($item->link_type, ['anchor', 'service'], true) || ! in_array($anchor, $this->hiddenAnchors, true);
        };

        $group = fn (BaseCollection $set): BaseCollection => $set->groupBy(fn (NavigationItem $i): string => (string) $i->getTranslation('group_heading', $this->locale));

        $this->nav = [
            'header' => $items->where('menu', 'header')->filter($keep)->values(),
            'mega' => $group($items->where('menu', 'mega')->filter($keep)),
            'footer' => $group($items->where('menu', 'footer')->filter($keep)),
            'legal' => $items->where('menu', 'legal')->values(),
        ];
    }
}
