<?php

declare(strict_types=1);

namespace App\Filament\Resources\ConstructionStages;

use App\Filament\Resources\ConstructionStages\Pages\CreateConstructionStage;
use App\Filament\Resources\ConstructionStages\Pages\EditConstructionStage;
use App\Filament\Resources\ConstructionStages\Pages\ListConstructionStages;
use App\Filament\Resources\RelationManagers\RevisionsRelationManager;
use App\Models\ConstructionStage;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Construction stages (6.6). Model, table and seeder belong to track B (estimator); this is the
 * content editor for the stage copy. The four seeded keys are locked.
 */
class ConstructionStageResource extends Resource
{
    protected static ?string $model = ConstructionStage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquare3Stack3d;

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'key';

    public static function form(Schema $schema): Schema
    {
        $list = fn (string $name): Repeater => Repeater::make($name)->simple(TextInput::make('item')->required())->reorderable()->defaultItems(0)->columnSpanFull();

        return $schema->components([
            Section::make()->columns(2)->schema([
                TextInput::make('key')->required()->maxLength(40)->alphaDash()->unique(ignoreRecord: true)
                    ->disabled(fn (?ConstructionStage $record): bool => $record !== null)->dehydrated(fn (?ConstructionStage $record): bool => $record === null)
                    ->helperText('Immutable after creation (used by the estimator).'),
                TextInput::make('name')->required()->maxLength(120),
                TextInput::make('short_name')->maxLength(60),
                TextInput::make('color_token')->maxLength(40),
                Textarea::make('summary')->rows(2)->columnSpanFull(),
                Textarea::make('description')->rows(3)->columnSpanFull(),
                $list('scope_items'),
                $list('excludes_items'),
                Toggle::make('is_priced'),
                Toggle::make('applies_storey_factor'),
                Select::make('default_rate_unit')->options(['sqft_covered' => 'Per sq ft covered', 'sqft_footprint' => 'Per sq ft footprint', 'marla_plot' => 'Per marla of plot']),
                Toggle::make('is_active'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->reorderable('sort')
            ->columns([
                TextColumn::make('key'),
                TextColumn::make('name'),
                IconColumn::make('is_priced')->boolean(),
                IconColumn::make('is_active')->boolean(),
                TextColumn::make('status')->badge(),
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
            'index' => ListConstructionStages::route('/'),
            'create' => CreateConstructionStage::route('/create'),
            'edit' => EditConstructionStage::route('/{record}/edit'),
        ];
    }
}
