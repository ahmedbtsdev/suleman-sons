<?php

declare(strict_types=1);

namespace App\Filament\Resources\Pages;

use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Filament\Resources\Pages\RelationManagers\PageSectionsRelationManager;
use App\Filament\Resources\RelationManagers\RevisionsRelationManager;
use App\Filament\Support\ContentTable;
use App\Filament\Support\SeoTab;
use App\Models\Page;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

/** Pages (6.3): home (system, sections), legal pages, generic pages. */
class PageResource extends Resource
{
    protected static ?string $model = Page::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentDuplicate;

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'slug';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                TextInput::make('title')->required()->maxLength(191)
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn ($state, callable $set, ?Page $record) => $record === null ? $set('slug', Str::slug((string) $state)) : null),
                TextInput::make('slug')->required()->maxLength(120)->unique(ignoreRecord: true)->alphaDash()
                    ->disabled(fn (?Page $record): bool => (bool) $record?->is_system)->dehydrated(fn (?Page $record): bool => ! $record?->is_system),
                Select::make('template')->options(['home' => 'Home', 'contact' => 'Contact (quotation form)', 'legal' => 'Legal', 'generic' => 'Generic'])->required()->default('generic')
                    ->disabled(fn (?Page $record): bool => (bool) $record?->is_system)->dehydrated(fn (?Page $record): bool => ! $record?->is_system),
                RichEditor::make('body')
                    ->toolbarButtons(['bold', 'italic', 'link', 'bulletList', 'orderedList', 'h3', 'undo', 'redo'])
                    ->visible(fn (?Page $record): bool => $record?->template !== 'home')
                    ->helperText(fn (?Page $record): string => $record?->template === 'contact'
                        ? 'Contact page: this text is the short intro under the heading. Phone, email, address and map come from Settings → Contact / General.'
                        : 'Legal text: PLACEHOLDER until the client provides it. The page stays a draft until then.')
                    ->columnSpanFull(),
            ]),
            SeoTab::make(sitemapDefault: true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->searchable(),
                TextColumn::make('slug'),
                TextColumn::make('template')->badge(),
                ...ContentTable::statusColumns(),
            ])
            ->filters([ContentTable::statusFilter()])
            ->recordActions([EditAction::make()]);
    }

    public static function getRelations(): array
    {
        return [PageSectionsRelationManager::class, RevisionsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPages::route('/'),
            'create' => CreatePage::route('/create'),
            'edit' => EditPage::route('/{record}/edit'),
        ];
    }
}
