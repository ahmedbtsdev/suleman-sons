<?php

declare(strict_types=1);

use App\Models\AssistantQuestion;
use App\Models\Commitment;
use App\Models\Faq;
use App\Models\JourneyChapter;
use App\Models\MaterialGuide;
use App\Models\MediaAsset;
use App\Models\NavigationItem;
use App\Models\PageSection;
use App\Models\ProcessStep;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\Service;
use App\Models\ServiceArea;

// Test 39 (BACKEND-PLAN 16.2): every seeded public string appears in resources/site-source/index.html.

/** Documented exceptions (BUILD-NOTES-A): strings that intentionally differ from the source. */
const SEED_EXCEPTIONS = [
    'Suleman Sons Contractors & Builders, Gujranwala', // og:image:alt changed per 10.1
    'Home', 'Privacy', 'Terms', // page titles (Privacy/Terms do appear; Home is the admin title)
    'Base', // service area note (appears as data-note="Base")
];

/** Keys inside JSON content that are not public copy. */
const NON_COPY_KEYS = ['href', 'icon_key', 'mode', 'slot', 'key', 'hero_image', 'media', 'inline_media', 'side_media', 'after_media', 'finale_media'];

function sourceCorpus(): string
{
    $html = (string) file_get_contents(resource_path('site-source/index.html'));
    $dom = new DOMDocument;
    libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="utf-8"?>'.$html, LIBXML_NOERROR | LIBXML_NOWARNING);
    libxml_clear_errors();

    $parts = [$dom->documentElement?->textContent ?? ''];
    foreach ((new DOMXPath($dom))->query('//@*') ?: [] as $attr) {
        $parts[] = $attr->nodeValue;
    }

    $text = implode("\n", $parts);
    $text = str_replace(["\\'", '\\"'], ["'", '"'], $text); // JS string escapes

    return normalizeText($text);
}

function normalizeText(string $s): string
{
    return trim((string) preg_replace('/\s+/u', ' ', html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
}

/** @return list<string> */
function stringsIn(mixed $value): array
{
    $out = [];
    if (is_array($value)) {
        foreach ($value as $k => $v) {
            if (is_string($k) && in_array($k, NON_COPY_KEYS, true)) {
                continue;
            }
            $out = [...$out, ...stringsIn($v)];
        }
    } elseif (is_string($value) && trim($value) !== '') {
        // Tokens ({count}, {Count}, {year}) are filled at render time: check the literal pieces.
        foreach (preg_split('/\{[A-Za-z]+\}/', strip_tags($value)) ?: [] as $piece) {
            if (trim($piece) !== '') {
                $out[] = normalizeText($piece);
            }
        }
    }

    return $out;
}

it('seeds only strings that appear in the approved HTML', function (): void {
    seedSite();
    $corpus = sourceCorpus();
    $seeded = [];

    $tr = fn ($model, array $attrs): array => collect($attrs)->flatMap(fn ($a) => stringsIn($model->getTranslations($a)))->all();

    foreach (PageSection::all() as $s) {
        $seeded['section '.$s->key] = [...stringsIn($s->content['en'] ?? []), ...stringsIn($s->getTranslations('sheet_label'))];
    }
    foreach (Service::all() as $m) {
        $seeded['service '.$m->slug] = [...$tr($m, ['name', 'short_description', 'scope_items', 'media_alt_override']), $m->enquiry_type];
    }
    foreach (JourneyChapter::all() as $m) {
        $seeded['chapter '.$m->key] = [...$tr($m, ['nav_label', 'label', 'title', 'body', 'media_alt_override']), ...stringsIn($m->extras['en'] ?? [])];
    }
    foreach (ProcessStep::all() as $m) {
        $seeded['step '.$m->number_label] = $tr($m, ['name', 'text']);
    }
    foreach (Project::all() as $m) {
        $seeded['project '.$m->slug] = $tr($m, ['title', 'type_label', 'scope', 'cover_alt_override']);
    }
    foreach (ProjectCategory::all() as $m) {
        $seeded['category '.$m->key] = $tr($m, ['name']);
    }
    foreach (MaterialGuide::all() as $m) {
        $seeded['guide '.$m->slug] = [...$tr($m, ['name', 'summary', 'body', 'media_alt_override', 'texture_aria_label']), ...stringsIn($m->comparison['en'] ?? [])];
    }
    foreach (Faq::all() as $m) {
        $seeded['faq '.$m->number_label] = $tr($m, ['question', 'answer']);
    }
    foreach (Commitment::all() as $m) {
        $seeded['commitment '.$m->id] = $tr($m, ['title', 'quote', 'signature']);
    }
    foreach (ServiceArea::all() as $m) {
        $seeded['area '.$m->city] = [$m->city, $m->region, ...$tr($m, ['note'])];
    }
    foreach (AssistantQuestion::all() as $m) {
        $seeded['assistant '.$m->key] = [$m->label, $m->question_en, $m->question_ru, ...stringsIn($m->chips)];
    }
    foreach (NavigationItem::all() as $m) {
        $seeded['nav '.$m->id] = $tr($m, ['label', 'group_heading']);
    }
    foreach (MediaAsset::all() as $m) {
        $seeded['media '.$m->title] = $tr($m, ['alt']);
    }

    $missing = [];
    foreach ($seeded as $where => $strings) {
        foreach ($strings as $s) {
            $s = normalizeText((string) $s);
            if ($s !== '' && ! in_array($s, SEED_EXCEPTIONS, true) && ! str_contains($corpus, $s)) {
                $missing[] = "{$where}: {$s}";
            }
        }
    }

    expect($missing)->toBe([]);
    expect(count($seeded))->toBeGreaterThan(80);
});
