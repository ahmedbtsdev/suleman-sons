<?php

declare(strict_types=1);

namespace App\Filament\Resources\NavigationItems;

use App\Filament\Resources\NavigationItems\Pages\CreateNavigationItem;
use App\Filament\Resources\NavigationItems\Pages\EditNavigationItem;
use App\Filament\Resources\NavigationItems\Pages\ListNavigationItems;
use App\Filament\Resources\RelationManagers\RevisionsRelationManager;
use App\Filament\Support\ContentTable;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Models\Service;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/** Header, mega menu, footer and legal links (6.11). Links to hidden sections are dropped automatically. */
class NavigationItemResource extends Resource
{
    protected static ?string $model = NavigationItem::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBars3;

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 15;

    protected static ?string $navigationLabel = 'Navigation';

    protected static ?string $recordTitleAttribute = 'id';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                Select::make('menu')->options(NavigationItem::MENUS)->required(),
                TextInput::make('group_heading')->maxLength(80)->helperText('Mega menu / footer column title.'),
                TextInput::make('label')->required()->maxLength(120),
                Select::make('link_type')->options(NavigationItem::LINK_TYPES)->required()->live(),
                TextInput::make('anchor')->maxLength(80)->placeholder('#cost-estimator')
                    ->visible(fn (Get $get): bool => in_array($get('link_type'), ['anchor', 'service'], true)),
                Select::make('page_id')->label('Page')->options(fn (): array => Page::query()->pluck('slug', 'id')->all())
                    ->visible(fn (Get $get): bool => $get('link_type') === 'page'),
                Select::make('service_id')->label('Service')
                    ->options(fn (): array => Service::query()->ordered()->get()->mapWithKeys(fn ($s) => [$s->id => $s->getTranslation('name', 'en')])->all())
                    ->visible(fn (Get $get): bool => $get('link_type') === 'service'),
                TextInput::make('url')->url()->maxLength(500)->visible(fn (Get $get): bool => $get('link_type') === 'url'),
                Toggle::make('opens_new_tab'),
                Toggle::make('is_button'),
                Toggle::make('has_mega')->label('Opens the mega menu'),
                Toggle::make('is_active')->default(true),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->reorderable('sort')
            ->columns([
                TextColumn::make('menu')->badge(),
                TextColumn::make('group_heading'),
                TextColumn::make('label')->searchable(),
                TextColumn::make('anchor'),
                IconColumn::make('is_active')->boolean(),
                ...ContentTable::statusColumns(),
            ])
            ->filters([SelectFilter::make('menu')->options(NavigationItem::MENUS)])
            ->recordActions([EditAction::make()]);
    }

    public static function getRelations(): array
    {
        return [RevisionsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListNavigationItems::route('/'),
            'create' => CreateNavigationItem::route('/create'),
            'edit' => EditNavigationItem::route('/{record}/edit'),
        ];
    }
}
