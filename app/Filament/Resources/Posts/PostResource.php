<?php

declare(strict_types=1);

namespace App\Filament\Resources\Posts;

use App\Filament\Resources\Posts\Pages\CreatePost;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Filament\Resources\Posts\Pages\ListPosts;
use App\Filament\Resources\RelationManagers\RevisionsRelationManager;
use App\Filament\Support\ContentTable;
use App\Filament\Support\SeoTab;
use App\Models\Post;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

/**
 * Blog posts (optional M12, track J). Drafts, publish, schedule, revisions and preview through the 6.2
 * mechanism (EditDraftableRecord); SEO tab (10.1). The blog and its links stay hidden until a post is published.
 */
class PostResource extends Resource
{
    protected static ?string $model = Post::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 40;

    protected static ?string $navigationLabel = 'Blog posts';

    protected static ?string $recordTitleAttribute = 'slug';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                TextInput::make('title')->required()->maxLength(191)
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn ($state, callable $set, ?Post $record) => $record === null ? $set('slug', Str::slug((string) $state)) : null),
                TextInput::make('slug')->required()->maxLength(120)->alphaDash()->unique(ignoreRecord: true)
                    ->helperText('Public URL: /blog/{slug}. Changing it on a published post adds a 301 from the old URL.'),
                Select::make('post_category_id')->label('Category')->relationship('category', 'slug')
                    ->getOptionLabelFromRecordUsing(fn ($record): string => (string) $record->getTranslation('name', app()->getLocale()))
                    ->preload(),
                TextInput::make('author_name')->maxLength(120)
                    ->helperText('Empty = written by the company. Only enter a real person who wrote this post.'),
                Textarea::make('summary')->rows(2)->maxLength(300)->columnSpanFull()
                    ->helperText('Shown on the blog list and used as the meta description when none is set.'),
                RichEditor::make('body')
                    ->toolbarButtons(['bold', 'italic', 'link', 'bulletList', 'orderedList', 'h2', 'h3', 'blockquote', 'undo', 'redo'])
                    ->required()
                    ->columnSpanFull(),
                ContentTable::mediaSelect('cover_media_asset_id', 'Cover image'),
                TextInput::make('cover_alt_override')->label('Cover alt text (override)')->maxLength(191),
            ]),
            SeoTab::make(sitemapDefault: true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('published_at', 'desc')
            ->columns([
                TextColumn::make('title')->searchable(),
                TextColumn::make('slug'),
                TextColumn::make('category.slug')->label('Category'),
                ...ContentTable::statusColumns(),
            ])
            ->filters([
                ContentTable::statusFilter(),
                SelectFilter::make('post_category_id')->label('Category')->relationship('category', 'slug'),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getRelations(): array
    {
        return [RevisionsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPosts::route('/'),
            'create' => CreatePost::route('/create'),
            'edit' => EditPost::route('/{record}/edit'),
        ];
    }
}
