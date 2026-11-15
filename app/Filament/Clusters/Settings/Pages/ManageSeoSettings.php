<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Settings\Pages;

use App\Models\MediaAsset;
use App\Models\User;
use App\Services\Content\ContentVersion;
use App\Services\Dashboard\LaunchChecklist;
use App\Services\Seo\SitemapBuilder;
use App\Settings\SeoSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ManageSeoSettings extends BaseSettingsPage
{
    protected static string $settings = SeoSettings::class;

    protected static bool $isPublic = true;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMagnifyingGlass;

    protected static ?string $navigationLabel = 'SEO defaults';

    protected static ?int $navigationSort = 8;

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Defaults')->columns(2)->schema([
                TextInput::make('title_template')->required()->helperText('{title} is replaced by the page title.'),
                TextInput::make('default_meta_title')->required(),
                Textarea::make('default_meta_description')->required()->columnSpanFull(),
                Select::make('default_og_asset_id')->label('Default share image')
                    ->options(fn (): array => MediaAsset::query()->pluck('title', 'id')->all())->searchable(),
                Select::make('organization_schema_type')->options(['GeneralContractor' => 'GeneralContractor', 'HomeAndConstructionBusiness' => 'HomeAndConstructionBusiness', 'Organization' => 'Organization'])->required(),
            ]),
            Section::make('Indexing')->columns(2)->schema([
                // 13.4: cannot be switched on while the launch checklist has red items. Switching it off is
                // always possible. A super_admin overrides with the confirmed header action "Allow indexing anyway".
                Toggle::make('allow_indexing')
                    ->disabled(fn (): bool => ! app(SeoSettings::class)->allow_indexing && ! self::launchReady()) // the saved value, not the live state
                    ->helperText(fn (?bool $state): string => $state
                        ? 'Search engines may index the site.'
                        : (self::launchReady()
                            ? 'Off: robots.txt disallows everything and every page is noindex.'
                            : 'Off: robots.txt disallows everything and every page is noindex. It cannot be switched on while the launch checklist (dashboard) has red items: '
                                .self::blockerList().'. A super admin can override with "Allow indexing anyway".')),
                TextInput::make('google_site_verification')
                    ->helperText('The token of Search Console\'s "HTML tag" method (rendered as <meta name="google-site-verification">). Alternatives: the DNS TXT record (nothing to enter here), or the "HTML file" method: enter the file name (e.g. google1234abcd.html) and /google1234abcd.html is served.'),
                TextInput::make('bing_site_verification')->helperText('Bing Webmaster "msvalidate.01" token.'),
                Textarea::make('robots_txt')->rows(8)->required()->columnSpanFull()
                    ->helperText('{sitemap_url} is replaced automatically. Ignored (Disallow: /) while "Allow indexing" is off.'),
                TagsInput::make('sitemap_extra_urls')->columnSpanFull(),
            ]),
            Section::make('Languages')->columns(2)->schema([
                Toggle::make('hreflang_enabled')->helperText('Keep off until real Urdu content exists.'),
                TextInput::make('x_default_locale')->required()->length(2),
            ]),
        ]);
    }

    /** 13.4 server-side guard: the form never switches indexing on while the checklist is red. */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (! empty($data['allow_indexing']) && ! app(SeoSettings::class)->allow_indexing && ! self::launchReady()) {
            $data['allow_indexing'] = false;
            Notification::make()->warning()->title('Indexing stays off')
                ->body('The launch checklist still has red items. A super admin can use "Allow indexing anyway".')->send();
        }

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('overrideIndexing')
                ->label('Allow indexing anyway')
                ->icon(Heroicon::OutlinedExclamationTriangle)
                ->color('danger')
                ->visible(fn (): bool => self::isSuperAdmin() && ! app(SeoSettings::class)->allow_indexing && ! self::launchReady())
                ->requiresConfirmation()
                ->modalHeading('Allow search engines to index the site?')
                ->modalDescription(fn (): string => 'The launch checklist still has red items: '.self::blockerList()
                    .'. Search engines may index the site before enquiries are fully set up. Continue only if you accept that.')
                ->modalSubmitActionLabel('Yes, allow indexing')
                ->action(function (): void {
                    abort_unless(self::isSuperAdmin(), 403);
                    $settings = app(SeoSettings::class);
                    $settings->allow_indexing = true;
                    $settings->save();
                    ContentVersion::bump();
                    activity('settings')->causedBy(auth()->user())->event('updated')
                        ->withProperties(['group' => 'seo', 'changes' => ['allow_indexing' => ['old' => false, 'new' => true]], 'override' => true, 'blockers' => array_column(self::blockers(), 'key')])
                        ->log('Indexing allowed by super admin override (launch checklist not green)');
                    $this->fillForm();
                    Notification::make()->success()->title('Indexing allowed (override)')->send();
                }),
            Action::make('rebuildSitemap')
                ->label('Rebuild sitemap now')
                ->icon(Heroicon::OutlinedArrowPath)
                ->action(function (): void {
                    $count = app(SitemapBuilder::class)->write();
                    Notification::make()->success()->title("Sitemap rebuilt ({$count} URLs)")->send();
                }),
            Action::make('viewRobots')->label('View robots.txt')->color('gray')->url(url('/robots.txt'), shouldOpenInNewTab: true),
        ];
    }

    public static function launchReady(): bool
    {
        return self::blockers() === [];
    }

    /** @return list<array{key: string, label: string, ok: bool, blocking: bool, detail: string}> red items, computed once per request */
    private static function blockers(): array
    {
        return once(fn (): array => app(LaunchChecklist::class)->blockers());
    }

    private static function blockerList(): string
    {
        return implode(', ', array_column(self::blockers(), 'label'));
    }

    private static function isSuperAdmin(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->hasRole('super_admin');
    }
}
