<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Estimator\Resources\MarlaStandards;

use App\Filament\Clusters\Estimator\EstimatorCluster;
use App\Filament\Clusters\Estimator\Resources\MarlaStandards\Pages\ManageMarlaStandards;
use App\Filament\Clusters\Estimator\Support\EstimatorForm;
use App\Models\MarlaStandard;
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

/** Marla standards in sq ft per marla (BACKEND-PLAN 4, 7.2). Marla size varies by society: never assume one. */
class MarlaStandardResource extends Resource
{
    protected static ?string $model = MarlaStandard::class;

    protected static ?string $cluster = EstimatorCluster::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    protected static ?string $navigationLabel = 'Marla standards';

    protected static ?string $modelLabel = 'marla standard';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                TextInput::make('sqft_per_marla')->label('Sq ft per marla')->numeric()->required()
                    ->minValue(100.01)->maxValue(500)->step('0.01')->unique(ignoreRecord: true),
                TextInput::make('label.en')->label('Label')->required()->maxLength(60),
                Toggle::make('is_default')->helperText('Leave off to make the user choose, as the site does today.'),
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
                TextColumn::make('sqft_per_marla')->label('Sq ft / marla'),
                EstimatorForm::translated('label'),
                IconColumn::make('is_default')->boolean(),
                ToggleColumn::make('is_active')->label('Active'),
            ])
            ->recordActions([
                EditAction::make()->after(fn () => EstimatorForm::changed()),
                EstimatorForm::guardDelete(DeleteAction::make(), fn (): ?string => null),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageMarlaStandards::route('/')];
    }
}
