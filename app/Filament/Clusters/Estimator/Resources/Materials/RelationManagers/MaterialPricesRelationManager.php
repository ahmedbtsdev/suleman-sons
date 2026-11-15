<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Estimator\Resources\Materials\RelationManagers;

use App\Estimator\RateResolver;
use App\Filament\Clusters\Estimator\Resources\Materials\Widgets\MaterialPriceChart;
use App\Filament\Clusters\Estimator\Support\EstimatorForm;
use App\Models\EstimateLocation;
use App\Models\MaterialPrice;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Dated price history (BACKEND-PLAN 7.7). Append-only: there is no delete; an edit is a correction
 * and is recorded in the activity log (LogsActivity on MaterialPrice).
 */
class MaterialPricesRelationManager extends RelationManager
{
    protected static string $relationship = 'prices';

    protected static ?string $title = 'Price history';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('price')->label('Price (PKR)')->numeric()->required()->minValue(0.01)->step('0.01'),
            DatePicker::make('effective_on')->required()->native(false)->default(fn () => RateResolver::today()),
            Select::make('estimate_location_id')->label('Location')->placeholder('All locations')
                ->options(fn (): array => EstimateLocation::query()->orderBy('sort')->get()
                    ->mapWithKeys(fn (EstimateLocation $l) => [$l->id => $l->getTranslation('label', 'en')])->all()),
            TextInput::make('source_note')->maxLength(255),
            Toggle::make('is_placeholder')->label('PLACEHOLDER price'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('effective_on', 'desc')
            ->columns([
                TextColumn::make('effective_on')->date()->sortable(),
                TextColumn::make('price')->numeric(2),
                TextColumn::make('location.city')->placeholder('All locations'),
                TextColumn::make('source_note')->limit(40),
                IconColumn::make('is_placeholder')->label('Placeholder')->boolean(),
                TextColumn::make('recorder.name')->label('Recorded by')->placeholder('–'),
                TextColumn::make('updated_at')->label('Corrected')->since()
                    ->state(fn (MaterialPrice $record) => $record->updated_at?->ne($record->created_at) ? $record->updated_at : null)
                    ->placeholder('–'),
            ])
            ->headerActions([
                CreateAction::make()->label('Record price')
                    ->mutateDataUsing(fn (array $data): array => $data + ['recorded_by' => auth()->id()])
                    ->after(function (): void {
                        EstimatorForm::changed('material.price_recorded');
                        $this->dispatch(MaterialPriceChart::REFRESH_EVENT);
                    }),
            ])
            ->recordActions([
                EditAction::make()->label('Correct')->after(function (): void {
                    EstimatorForm::changed('material.price_corrected');
                    $this->dispatch(MaterialPriceChart::REFRESH_EVENT);
                }),
            ]);
    }
}
