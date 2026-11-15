<?php

declare(strict_types=1);

namespace App\Filament\Resources\JourneyChapters;

use App\Filament\Resources\JourneyChapters\Pages\EditJourneyChapter;
use App\Filament\Resources\JourneyChapters\Pages\ListJourneyChapters;
use App\Filament\Resources\RelationManagers\RevisionsRelationManager;
use App\Filament\Support\ContentTable;
use App\Models\ConstructionStage;
use App\Models\JourneyChapter;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Schema as DbSchema;
use UnitEnum;

/** Journey chapters (6.7). The extras form switches on the locked key; slot keys are read-only. */
class JourneyChapterResource extends Resource
{
    protected static ?string $model = JourneyChapter::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMap;

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'key';

    public static function form(Schema $schema): Schema
    {
        $slot = fn (): TextInput => TextInput::make('slot')->label('Slot (locked)')->disabled()->dehydrated();

        return $schema->components([
            Section::make('Chapter')->columns(2)->schema([
                TextInput::make('key')->label('Key (locked)')->disabled()->dehydrated(false),
                TextInput::make('nav_label')->required()->maxLength(120),
                TextInput::make('label')->required()->maxLength(120),
                TextInput::make('title')->required()->maxLength(120),
                Textarea::make('body')->required()->rows(4)->columnSpanFull(),
                ContentTable::mediaSelect('media_asset_id'),
                TextInput::make('media_alt_override')->label('Alt text here'),
                Select::make('construction_stage_id')->label('Construction stage')
                    ->options(fn (): array => DbSchema::hasTable('construction_stages')
                        ? ConstructionStage::query()->orderBy('sort')->get()->mapWithKeys(fn ($s) => [$s->id => $s->getTranslation('name', 'en')])->all()
                        : []),
            ]),
            Section::make('Drawing labels')->schema(fn (?JourneyChapter $record): array => [
                Group::make(match ($record?->key) {
                    'vision' => [Repeater::make('floors')->schema([
                        TextInput::make('key')->disabled()->dehydrated(),
                        TextInput::make('tab_label')->required(),
                        Repeater::make('rooms')->schema([$slot(), TextInput::make('label')->required(), Textarea::make('note')->required()->rows(2)])
                            ->columns(3)->addable(false)->deletable(false)->reorderable(false),
                    ])->addable(false)->deletable(false)->reorderable(false)],
                    'foundation' => [Repeater::make('hotspots')->schema([$slot(), TextInput::make('aria_label')->required(), Textarea::make('text')->required()->rows(2)])
                        ->columns(3)->addable(false)->deletable(false)->reorderable(false)],
                    'red_structure' => [Repeater::make('svg_labels')->simple(TextInput::make('label')->required())->addable(false)->deletable(false)->reorderable(false)],
                    'grey_structure' => [Repeater::make('callouts')->schema([$slot(), TextInput::make('text')->required()])
                        ->columns(2)->addable(false)->deletable(false)->reorderable(false)],
                    'finishing' => [Repeater::make('swatches')->schema([$slot(), TextInput::make('label')->required()])
                        ->columns(2)->addable(false)->deletable(false)->reorderable(false)],
                    default => [],
                })->statePath('extras.en'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->columns([
                TextColumn::make('nav_label'),
                TextColumn::make('title'),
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
            'index' => ListJourneyChapters::route('/'),
            'edit' => EditJourneyChapter::route('/{record}/edit'),
        ];
    }
}
