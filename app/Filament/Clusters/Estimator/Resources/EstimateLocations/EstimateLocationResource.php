<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Estimator\Resources\EstimateLocations;

use App\Filament\Clusters\Estimator\EstimatorCluster;
use App\Filament\Clusters\Estimator\Resources\EstimateLocations\Pages\ManageEstimateLocations;
use App\Filament\Clusters\Estimator\Support\EstimatorForm;
use App\Models\EstimateLocation;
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

/** Estimate locations (BACKEND-PLAN 7.2). An empty multiplier means "on request / we will confirm". */
class EstimateLocationResource extends Resource
{
    protected static ?string $model = EstimateLocation::class;

    protected static ?string $cluster = EstimatorCluster::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static ?string $navigationLabel = 'Locations';

    protected static ?string $modelLabel = 'location';

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                TextInput::make('city')->required()->maxLength(80),
                TextInput::make('area')->maxLength(120),
                TextInput::make('label.en')->label('Label')->required()->maxLength(120),
                TextInput::make('multiplier')->numeric()->minValue(0)->maxValue(99)->step('0.0001')
                    ->helperText('Leave empty = priced on request (the estimate shows no money for this location).'),
                TextInput::make('travel_min_pkr')->label('Travel min (PKR)')->numeric()->integer()->minValue(0),
                TextInput::make('travel_max_pkr')->label('Travel max (PKR)')->numeric()->integer()->minValue(0)->gte('travel_min_pkr'),
                Toggle::make('is_serviceable')->default(true),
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
                TextColumn::make('city'),
                TextColumn::make('multiplier')->placeholder('On request'),
                TextColumn::make('travel')->state(fn (EstimateLocation $r): string => $r->travel_min_pkr === null && $r->travel_max_pkr === null
                    ? '–'
                    : number_format((int) $r->travel_min_pkr).' – '.number_format((int) $r->travel_max_pkr)),
                IconColumn::make('is_serviceable')->boolean(),
                ToggleColumn::make('is_active')->label('Active'),
            ])
            ->recordActions([
                EditAction::make()->after(fn () => EstimatorForm::changed()),
                EstimatorForm::guardDelete(DeleteAction::make(), fn (): ?string => null),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageEstimateLocations::route('/')];
    }
}
