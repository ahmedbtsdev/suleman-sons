<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Estimator\Resources\PlotPresets;

use App\Filament\Clusters\Estimator\EstimatorCluster;
use App\Filament\Clusters\Estimator\Resources\PlotPresets\Pages\ManagePlotPresets;
use App\Filament\Clusters\Estimator\Support\EstimatorForm;
use App\Models\PlotPreset;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

/** Plot size presets (BACKEND-PLAN 7.2). 1 Kanal = 20 marla. */
class PlotPresetResource extends Resource
{
    protected static ?string $model = PlotPreset::class;

    protected static ?string $cluster = EstimatorCluster::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquare3Stack3d;

    protected static ?string $navigationLabel = 'Plot presets';

    protected static ?string $modelLabel = 'plot preset';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                TextInput::make('label.en')->label('Label')->required()->maxLength(40)->helperText('As shown on the tile, e.g. "5 Marla".'),
                TextInput::make('marla_count')->numeric()->required()->minValue(0.01)->maxValue(100000)->step('0.01')
                    ->helperText('Marla count. A kanal preset is 20 × the number of kanal.'),
                Toggle::make('is_kanal'),
                TextInput::make('sort')->numeric()->minValue(0)->default(0),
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
                EstimatorForm::translated('label'),
                TextColumn::make('marla_count'),
                IconColumn::make('is_kanal')->boolean(),
                ToggleColumn::make('is_active')->label('Active'),
            ])
            ->recordActions([
                EditAction::make()->after(fn () => EstimatorForm::changed()),
                EstimatorForm::guardDelete(DeleteAction::make(), fn (): ?string => null),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManagePlotPresets::route('/')];
    }
}
