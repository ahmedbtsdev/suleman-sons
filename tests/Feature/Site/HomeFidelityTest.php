<?php

declare(strict_types=1);
use App\Models\PageSection;
use App\Services\Content\ContentVersion;
use Illuminate\Support\Facades\Route;

// Test 40 / BACKEND-PLAN 13.2: "/" rendered from the seeded CMS equals the approved source.
// Compares the text of every [data-section] element, then the sets of ids, data-* attribute names
// and class names inside <main> (and the footer). Allowed differences: asset src/srcset/href,
// new data-cms-* attributes, the SS_CONFIG script.

function fidelityDom(string $html): DOMDocument
{
    $dom = new DOMDocument;
    libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="utf-8"?>'.$html, LIBXML_NOERROR | LIBXML_NOWARNING);
    libxml_clear_errors();

    return $dom;
}

function fidelityText(DOMNode $node): string
{
    $clone = $node->cloneNode(true);
    foreach (['script', 'style'] as $tag) {
        foreach (iterator_to_array($clone instanceof DOMElement ? $clone->getElementsByTagName($tag) : []) as $el) {
            $el->parentNode?->removeChild($el);
        }
    }

    return trim((string) preg_replace('/\s+/u', ' ', $clone->textContent));
}

/** @return array{ids: list<string>, data: list<string>, classes: list<string>} */
function fidelityInventory(DOMDocument $dom, string $rootXpath): array
{
    $xp = new DOMXPath($dom);
    $ids = $data = $classes = [];

    foreach ($xp->query($rootXpath.'/descendant-or-self::*') ?: [] as $el) {
        /** @var DOMElement $el */
        foreach ($el->attributes ?? [] as $attr) {
            if ($attr->name === 'id') {
                $ids[] = $attr->value;
            } elseif (str_starts_with($attr->name, 'data-') && ! str_starts_with($attr->name, 'data-cms-')) {
                $data[] = $attr->name;
            } elseif ($attr->name === 'class') {
                foreach (preg_split('/\s+/', trim($attr->value)) ?: [] as $cls) {
                    if ($cls !== '') {
                        $classes[] = $cls;
                    }
                }
            }
        }
    }

    $u = fn (array $a): array => array_values(array_unique($a));
    $s = function (array $a): array {
        sort($a);

        return $a;
    };

    return ['ids' => $s($u($ids)), 'data' => $s($u($data)), 'classes' => $s($u($classes))];
}

beforeEach(function (): void {
    seedSite();
    // Sections added after the approved source (owner request, 2026-11-27) are compared in their own tests.
    PageSection::query()->whereIn('key', ['our-team'])->update(['is_visible' => false]);
    ContentVersion::bump();
});

it('renders every data-section with exactly the source text', function (): void {
    $source = fidelityDom((string) file_get_contents(resource_path('site-source/index.html')));
    $rendered = fidelityDom($this->get('/')->assertOk()->getContent());
    $sx = new DOMXPath($source);
    $rx = new DOMXPath($rendered);

    $sections = $sx->query('//*[@data-section]');
    expect($sections->length)->toBe(15);

    $diffs = [];
    foreach ($sections as $sec) {
        /** @var DOMElement $sec */
        $name = $sec->getAttribute('data-section');
        $match = $rx->query('//*[@data-section="'.$name.'"]');

        if ($match->length !== 1) {
            $diffs[] = "{$name}: missing in rendered page";

            continue;
        }

        $a = fidelityText($sec);
        $b = fidelityText($match->item(0));
        if ($a !== $b) {
            $i = 0;
            while ($i < min(strlen($a), strlen($b)) && $a[$i] === $b[$i]) {
                $i++;
            }
            $diffs[] = "{$name}: differs at {$i}\n  source:   ...".substr($a, max(0, $i - 60), 160)."\n  rendered: ...".substr($b, max(0, $i - 60), 160);
        }
    }

    expect($diffs)->toBe([]);
});

it('keeps every id, data-* attribute and class of the source', function (): void {
    $source = fidelityDom((string) file_get_contents(resource_path('site-source/index.html')));
    $rendered = fidelityDom($this->get('/')->getContent());

    foreach (['//main', '//footer', '//*[@id="site-nav"]', '//*[@id="mega"]'] as $root) {
        $a = fidelityInventory($source, $root);
        $b = fidelityInventory($rendered, $root);

        foreach (['ids', 'data', 'classes'] as $kind) {
            expect(['root' => $root, 'kind' => $kind, 'missing' => array_values(array_diff($a[$kind], $b[$kind])), 'extra' => array_values(array_diff($b[$kind], $a[$kind]))])
                ->toBe(['root' => $root, 'kind' => $kind, 'missing' => [], 'extra' => []]);
        }
    }
});

it('loads the extracted assets and a placeholder-free SS_CONFIG', function (): void {
    $html = $this->get('/')->getContent();

    expect($html)->toContain('/site/css/site.css?v=')
        ->toContain('/site/js/runtime.js?v=')
        ->toContain('/site/js/site.js?v=')
        ->toContain('window.SS_CONFIG = ')
        ->not->toContain('assets/images/')
        ->not->toContain('PLACEHOLDER');

    preg_match('/window\.SS_CONFIG = (\{.*?\});<\/script>/s', $html, $m);
    $config = json_decode($m[1], true);
    expect($config['pricesVisible'])->toBeFalse()
        // M7: site.js reads SS_CONFIG; enquiries go to the API (13.3).
        ->and($config['enquiryEndpoint'])->toBe(url('/api/v1/enquiries'))
        ->and(Route::has('api.v1.enquiries.store'))->toBeTrue()
        ->and($config['whatsapp'])->toBe('')
        ->and($config['email'])->toBe('')
        ->and($config['honeypot'])->toBe('company_website');

    // The extracted files are verbatim copies of the source blocks. site.js carries only the M7 wiring
    // of 13.3: every source line is still there except exactly the lines listed below (docs/BUILD-NOTES-D.md).
    $src = (string) file_get_contents(resource_path('site-source/index.html'));
    preg_match_all('#<script>\n?(.*?)</script>#s', $src, $scripts);
    $siteJs = (string) file_get_contents(public_path('site/js/site.js'));
    $have = array_flip(array_map('trim', explode("\n", $siteJs)));
    $changed = [];
    foreach (explode("\n", $scripts[1][6]) as $line) {
        if (trim($line) !== '' && ! isset($have[trim($line)])) {
            $changed[] = trim($line);
        }
    }
    $expectedPrefixes = [
        "var ENQUIRY_ENDPOINT = '';", // 13.3 config block from SS_CONFIG
        "var ENQUIRY_WHATSAPP = '';",
        "var ENQUIRY_EMAIL = '';",
        'var E=INIT(),prevE={floors:0,porch:false', // + tracking flags
        'if(n===6){results();}', // + estimator_completed beacon
        "if(key==='type'){E.type=v;}", // + estimator_started beacon
        'function swatches(){if(E.quality===lastQ', // swatches from the quality tiers table
        'var rate=RATE_CONFIG.rates[E.type]&&RATE_', // money only from the API (13.3 item 1)
        'var ok=!!(RATE_CONFIG.verified&&rate&&typ',
        "\$('#est-money').hidden=!ok;\$('#est-norat",
        "if(ok){var cur=RATE_CONFIG.currency+' ',g",
        "R('m-grey').textContent=cur+fmt(g);R('m-f",
        'var Q=[', // assistant questions from the CMS, source list kept as fallback
        'function answer(v){var q=Q[cur];if(!q){re', // + assistant_started beacon
        "prefillEnquiry({type:tm[A.type]||'',plot:", // + assistant_answers
        'if(ENQUIRY_ENDPOINT&&window.fetch){busy(t', // 13.3 item 4: 2xx / 422 / 429 / fallback
        'else if(ENQUIRY_WHATSAPP||ENQUIRY_EMAIL){',
        'else{try{var keep={};fd.forEach(function(',
    ];
    expect($changed)->toHaveCount(count($expectedPrefixes));
    foreach ($expectedPrefixes as $i => $prefix) {
        expect(str_starts_with($changed[$i], $prefix))->toBeTrue("changed line {$i} should start with {$prefix}, got ".substr($changed[$i], 0, 60));
    }
    expect($siteJs)->toContain('var SS_CFG = window.SS_CONFIG || {};')
        ->and($html)->toContain('/site/js/ss-api.js?v=')
        ->and(filesize(public_path('site/js/ss-api.js')))->toBeLessThan(8 * 1024);
    preg_match_all('#<style>\n?(.*?)</style>#s', $src, $styles);
    expect((string) file_get_contents(public_path('site/css/site.css')))->toContain($styles[1][0])->toContain($styles[1][1]);
});

it('serves noindex while indexing is not allowed and keeps the source hash', function (): void {
    expect(strtoupper(hash_file('sha256', resource_path('site-source/index.html'))))
        ->toBe('11C2D188EAEC5624FC0BED9A19049B4D3ABC7CEF5467F83FCA99D0F91DBB155B');

    $this->get('/')->assertSee('<meta name="robots" content="noindex">', false);
});
