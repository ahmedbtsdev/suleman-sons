<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Estimator\Resources\QualityTiers;

use App\Enums\PriceMode;
use App\Filament\Clusters\Estimator\EstimatorCluster;
use App\Filament\Clusters\Estimator\Resources\QualityTiers\Pages\ManageQualityTiers;
use App\Filament\Clusters\Estimator\Support\EstimatorForm;
use App\Models\AddonRate;
use App\Models\QualityTier;
use App\Models\RateLine;
use BackedEnum;
use Filament\Actions\DeleteAction;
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
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

/** Quality tiers and their drawing-panel swatches (BACKEND-PLAN 7.2). Custom is never auto-priced. */
class QualityTierResource extends Resource
{
    protected static ?string $model = QualityTier::class;

    protected static ?string $cluster = EstimatorCluster::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSwatch;

    protected static ?string $navigationLabel = 'Quality tiers';

    protected static ?string $modelLabel = 'quality tier';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                TextInput::make('key')->required()->maxLength(30)->alphaDash()->unique(ignoreRecord: true)->disabledOn('edit'),
                TextInput::make('name.en')->label('Name')->required()->maxLength(60),
                Textarea::make('description.en')->label('Description')->rows(2)->columnSpanFull(),
                Select::make('price_mode')->options(PriceMode::class)->default(PriceMode::Auto->value)->required(),
                TextInput::make('sort')->numeric()->minValue(0)->default(0),
                Toggle::make('is_active')->default(true),
            ]),
            Section::make('Swatches (drawing panel)')->schema([
                Repeater::make('swatches')->hiddenLabel()->maxItems(3)->columns(2)->schema([
                    TextInput::make('css_background')->label('CSS background')->required()->maxLength(255)
                        ->helperText('A design token or gradient, e.g. var(--paper-warm).'),
                    TextInput::make('label')->required()->maxLength(60),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->reorderable('sort')
            ->columns([
                TextColumn::make('key')->fontFamily('mono')->size('xs'),
                EstimatorForm::translated('name'),
                TextColumn::make('price_mode')->badge(),
                TextColumn::make('swatch_labels')->label('Swatches')
                    ->state(fn (QualityTier $record): string => collect($record->swatches ?? [])->pluck('label')->implode(' · ')),
                ToggleColumn::make('is_active')->label('Active'),
            ])
            ->recordActions([
                EditAction::make()->after(fn () => EstimatorForm::changed()),
                EstimatorForm::guardDelete(DeleteAction::make(), fn (QualityTier $record): ?string => RateLine::query()->where('quality_tier_id', $record->id)->exists()
                    || AddonRate::query()->where('quality_tier_id', $record->id)->exists()
                    ? 'Rate lines use this tier. Deactivate it instead.'
                    : null),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageQualityTiers::route('/')];
    }
}
