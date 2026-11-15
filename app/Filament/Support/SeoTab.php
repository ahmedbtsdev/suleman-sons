<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Models\SeoMeta;
use App\Services\Seo\SeoAuditor;
use App\Services\Seo\SeoResolver;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;

/**
 * 6.13 / 10.1: the shared "SEO" part of every page/service/project/guide form (SeoTab::make()).
 * Bound to the record's seo_meta row (morphOne, English). SEO meta is saved live on every save
 * (also on "Save draft"); it is not routed through pending_changes (docs/BUILD-NOTES-D.md).
 * Length hints warn, never block (10.1).
 */
final class SeoTab
{
    public const KEY = 'seo-meta';

    /** @param bool $sitemapDefault default of "Include in sitemap" for a new row (false for services/guides, 10.3) */
    public static function make(bool $sitemapDefault = true): Section
    {
        return Section::make('SEO')
            ->key(self::KEY)
            ->relationship('seoMeta')
            ->collapsed()
            ->columns(2)
            ->columnSpanFull()
            ->schema([
                TextInput::make('meta_title')->maxLength(255)->live(onBlur: true)
                    ->helperText(fn (?string $state): string => self::lengthHint($state, 60, 'Recommended ≤ 60 characters. Start with "!" to skip the title template.')),
                TextInput::make('focus_keyword')->maxLength(120),
                Textarea::make('meta_description')->rows(2)->maxLength(500)->live(onBlur: true)->columnSpanFull()
                    ->helperText(fn (?string $state): string => self::lengthHint($state, 160, 'Recommended 70–160 characters. Empty = summary of the item, then the site default.')),
                TextInput::make('og_title')->label('Share title')->maxLength(255),
                ContentTable::mediaSelect('og_image_asset_id', 'Share image (OG)'),
                Textarea::make('og_description')->label('Share description')->rows(2)->maxLength(500)->columnSpanFull(),
                Select::make('twitter_card')->options(['summary_large_image' => 'Large image', 'summary' => 'Summary'])->default('summary_large_image')->selectablePlaceholder(false),
                TextInput::make('canonical_url')->url()->maxLength(500)->helperText('Empty = this page itself.'),
                Toggle::make('robots_index')->label('Allow indexing (index)')->default(true)
                    ->helperText('While "Allow indexing" is off in SEO defaults, every page is noindex anyway.'),
                Toggle::make('robots_follow')->label('Follow links (follow)')->default(true),
                TextInput::make('robots_extra')->placeholder('max-image-preview:large')->maxLength(120),
                TextInput::make('breadcrumb_label')->maxLength(120),
                Toggle::make('sitemap_include')->label('Include in sitemap')->default($sitemapDefault),
                TextInput::make('sitemap_priority')->numeric()->minValue(0)->maxValue(1)->step(0.1)->default(0.5),
                Select::make('sitemap_changefreq')->options(array_combine(SeoMeta::CHANGEFREQ, SeoMeta::CHANGEFREQ))->default('monthly')->selectablePlaceholder(false),
                Textarea::make('schema_extra')->label('Extra JSON-LD properties (JSON object, merged)')->rows(3)->columnSpanFull()
                    ->formatStateUsing(fn ($state): ?string => is_array($state) && $state !== [] ? json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null)
                    ->dehydrateStateUsing(fn ($state): ?array => is_string($state) && trim($state) !== '' ? (is_array($d = json_decode($state, true)) ? $d : null) : null)
                    ->rule('nullable')->rule('json'),
                TextEntry::make('preview')->label('Search preview (resolved)')->columnSpanFull()
                    ->state(fn ($livewire): HtmlString => self::preview(method_exists($livewire, 'getRecord') ? $livewire->getRecord() : null)),
                // 10.8 (track H): the stored SeoAuditor score ring and checklist.
                TextEntry::make('seo_audit')->label('SEO checklist')->columnSpanFull()
                    ->state(fn ($livewire): HtmlString => self::audit(method_exists($livewire, 'getRecord') ? $livewire->getRecord() : null)),
            ]);
    }

    private static function lengthHint(?string $state, int $max, string $help): string
    {
        $length = mb_strlen((string) $state);

        return $length > $max ? "{$length} characters: longer than the recommended {$max}. ".$help : ($length > 0 ? "{$length} characters. " : '').$help;
    }

    private static function audit(?Model $record): HtmlString
    {
        $stored = $record !== null && $record->exists ? SeoAuditor::stored($record) : null;
        if ($stored === null) {
            return new HtmlString('<em>Not audited yet. Run “Re-audit all” on the SEO overview page.</em>');
        }

        $score = $stored['score'];
        $color = $score >= 80 ? '#15803d' : ($score >= 50 ? '#b45309' : '#b91c1c');
        $items = $stored['issues'] === []
            ? '<li>No issues found.</li>'
            : implode('', array_map(fn (array $i): string => '<li><small style="text-transform:uppercase;opacity:.7">'.e($i['severity'] ?? '').'</small> '.e($i['message'] ?? '').'</li>', $stored['issues']));

        return new HtmlString('<div style="display:flex;gap:1rem;align-items:flex-start">'
            .'<span style="flex:none;display:inline-flex;align-items:center;justify-content:center;width:3rem;height:3rem;border-radius:9999px;border:4px solid '.$color.';font-weight:700;color:'.$color.'">'.$score.'</span>'
            .'<div><ul style="margin:0;padding-left:1rem;list-style:disc">'.$items.'</ul><small style="opacity:.7">Audited '.e($stored['audited_at'] ?? '').'</small></div></div>');
    }

    private static function preview(?Model $record): HtmlString
    {
        $owner = $record;
        if ($owner === null || ! $owner->exists || ! method_exists($owner, 'publicPath')) {
            return new HtmlString('<em>Save the record first.</em>');
        }

        $meta = SeoResolver::for($owner, 'en');
        $url = $meta['canonical'];
        $rich = 'https://search.google.com/test/rich-results?url='.urlencode($url);

        return new HtmlString('<div><strong>'.e($meta['title']).'</strong><br><span style="color:#0a7d33">'.e($url).'</span><br>'.e($meta['description'])
            .'<br><small>robots: '.e($meta['robots'] ?? 'index, follow').' · <a href="'.e($rich).'" target="_blank" rel="noopener" style="text-decoration:underline">Test in Rich Results Test</a></small></div>');
    }
}
