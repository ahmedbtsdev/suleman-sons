<?php

declare(strict_types=1);

namespace App\Filament\Resources\PageSections;

use App\Cms\SectionTypeRegistry;
use App\Filament\Resources\PageSections\Pages\EditPageSection;
use App\Filament\Resources\PageSections\Pages\ListPageSections;
use App\Filament\Resources\RelationManagers\RevisionsRelationManager;
use App\Filament\Support\ContentTable;
use App\Models\PageSection;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/** Home-page sections (6.3). The form is built from the section's SectionType::schema(). */
class PageSectionResource extends Resource
{
    protected static ?string $model = PageSection::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Home sections';

    protected static ?string $recordTitleAttribute = 'anchor_id';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Section')->columns(3)->schema([
                TextInput::make('anchor_id')->label('Anchor (locked)')->disabled()->dehydrated(false),
                TextInput::make('type')->label('Type (locked)')->disabled()->dehydrated(false),
                TextInput::make('nav_ground')->label('Nav ground (design token, locked)')->disabled()->dehydrated(false),
                TextInput::make('sheet_label')->label('Sheet label')->maxLength(120),
                Toggle::make('is_visible')->label('Visible')
                    ->helperText('Hiding a section also removes its menu and footer links.'),
            ]),
            Section::make('Content (English)')->columns(2)->schema(fn (?PageSection $record): array => $record === null ? [] : [
                Group::make(SectionTypeRegistry::get($record->type)::schema())->statePath('content.en')->columns(2)->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->reorderable('sort')
            ->columns([
                TextColumn::make('sort')->label('#'),
                TextColumn::make('sheet_label')->label('Sheet')->placeholder('Cover'),
                TextColumn::make('anchor_id')->label('Anchor')->prefix('#')->searchable(),
                TextColumn::make('type')->badge(),
                TextColumn::make('is_visible')->label('Visible')->badge()->formatStateUsing(fn (bool $state): string => $state ? 'Visible' : 'Hidden')
                    ->color(fn (bool $state): string => $state ? 'success' : 'gray'),
                ...ContentTable::statusColumns(),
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
            'index' => ListPageSections::route('/'),
            'edit' => EditPageSection::route('/{record}/edit'),
        ];
    }
}
