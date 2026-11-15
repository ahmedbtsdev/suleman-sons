<?php

declare(strict_types=1);

namespace App\Filament\Resources\MaterialGuides;

use App\Enums\MaterialGuideKind;
use App\Filament\Resources\MaterialGuides\Pages\CreateMaterialGuide;
use App\Filament\Resources\MaterialGuides\Pages\EditMaterialGuide;
use App\Filament\Resources\MaterialGuides\Pages\ListMaterialGuides;
use App\Filament\Resources\RelationManagers\RevisionsRelationManager;
use App\Filament\Support\ContentTable;
use App\Filament\Support\SeoTab;
use App\Models\MaterialGuide;
use App\Models\Service;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/** Materials & finishing guide (6.10). Comparison rows must have columns-1 cells. */
class MaterialGuideResource extends Resource
{
    protected static ?string $model = MaterialGuide::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 9;

    protected static ?string $recordTitleAttribute = 'slug';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Entry')->columns(2)->schema([
                TextInput::make('name')->required()->maxLength(120),
                TextInput::make('slug')->required()->alphaDash()->maxLength(120)->unique(ignoreRecord: true),
                Select::make('kind')->options(MaterialGuideKind::class)->required()->default('material')->live(),
                TextInput::make('number_label')->required()->maxLength(5),
                TextInput::make('summary')->required()->maxLength(255)->columnSpanFull()->label('Index line'),
                Textarea::make('body')->rows(3)->columnSpanFull(),
            ]),
            Section::make('Visual')->columns(2)->visible(fn (Get $get): bool => in_array($get('kind'), ['material', MaterialGuideKind::Material], true))->schema([
                Select::make('visual_type')->options(['image' => 'Image', 'texture' => 'Texture', 'none' => 'None'])->required()->default('none'),
                ContentTable::mediaSelect('media_asset_id'),
                TextInput::make('media_alt_override')->label('Alt text here'),
                Select::make('media_class')->options(array_combine(Service::MEDIA_CLASSES, Service::MEDIA_CLASSES)),
                Select::make('texture_key')->options(array_combine(MaterialGuide::TEXTURES, MaterialGuide::TEXTURES)),
                TextInput::make('texture_aria_label'),
                TextInput::make('diagram_key')->label('Diagram (fixed SVG, locked)')->disabled()->dehydrated(),
            ]),
            Section::make('Comparison table')->visible(fn (Get $get): bool => in_array($get('kind'), ['material', MaterialGuideKind::Material], true))->schema([
                Group::make([
                    TagsInput::make('columns')->required()->helperText('First column is the row header ("Compare").'),
                    Repeater::make('rows')->schema([
                        TextInput::make('label')->required(),
                        TagsInput::make('cells')->required()
                            ->rule(fn (Get $get) => function (string $attribute, mixed $value, \Closure $fail) use ($get): void {
                                $columns = (array) $get('../../columns');
                                if (count((array) $value) !== max(0, count($columns) - 1)) {
                                    $fail('Each row needs exactly '.(count($columns) - 1).' cells (one per compared option).');
                                }
                            }),
                    ])->columns(2)->reorderable(),
                ])->statePath('comparison.en'),
            ]),
            Section::make('Stage comparison lists')->visible(fn (Get $get): bool => in_array($get('kind'), ['stage_comparison', MaterialGuideKind::StageComparison], true))->schema([
                Group::make([
                    TagsInput::make('columns')->required(),
                    Repeater::make('lists')->simple(TagsInput::make('items')->required())->addable(false)->deletable(false),
                ])->statePath('comparison.en'),
            ]),
            Section::make('Plot tools copy')->visible(fn (Get $get): bool => in_array($get('kind'), ['plot_tools', MaterialGuideKind::PlotTools], true))->schema([
                Group::make([
                    Repeater::make('floor_configs')->simple(Textarea::make('text')->required()->rows(2))->addable(false)->deletable(false),
                ])->statePath('comparison.en'),
            ]),
            SeoTab::make(sitemapDefault: false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->reorderable('sort')
            ->columns([
                TextColumn::make('number_label')->label('#'),
                TextColumn::make('name'),
                TextColumn::make('kind')->badge(),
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
            'index' => ListMaterialGuides::route('/'),
            'create' => CreateMaterialGuide::route('/create'),
            'edit' => EditMaterialGuide::route('/{record}/edit'),
        ];
    }
}
