<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Estimator\Resources\Materials;

use App\Estimator\RateResolver;
use App\Filament\Clusters\Estimator\EstimatorCluster;
use App\Filament\Clusters\Estimator\Resources\Materials\Pages\CreateMaterial;
use App\Filament\Clusters\Estimator\Resources\Materials\Pages\EditMaterial;
use App\Filament\Clusters\Estimator\Resources\Materials\Pages\ListMaterials;
use App\Filament\Clusters\Estimator\Resources\Materials\RelationManagers\MaterialPricesRelationManager;
use App\Filament\Clusters\Estimator\Support\EstimatorForm;
use App\Models\Material;
use App\Models\MaterialPrice;
use App\Models\RateVersion;
use BackedEnum;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Materials with dated price history (BACKEND-PLAN 7.7). Prices are append-only; edits are logged corrections. */
class MaterialResource extends Resource
{
    protected static ?string $model = Material::class;

    protected static ?string $cluster = EstimatorCluster::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCube;

    protected static ?string $navigationLabel = 'Materials';

    protected static ?string $modelLabel = 'material';

    protected static ?int $navigationSort = 8;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                TextInput::make('key')->required()->maxLength(30)->alphaDash()->unique(ignoreRecord: true)->disabledOn('edit'),
                TextInput::make('name.en')->label('Name')->required()->maxLength(60),
                TextInput::make('unit.en')->label('Unit')->required()->maxLength(60)->helperText('e.g. "per 50 kg bag".'),
                TextInput::make('sort')->numeric()->minValue(0)->default(0),
                Toggle::make('is_public')->label('Show on the public price widget')
                    ->helperText('Only used when EstimatorSettings "show material prices publicly" is on. Never with PLACEHOLDER prices.'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->modifyQueryUsing(fn ($query) => $query->with('latestPrice'))
            ->columns([
                TextColumn::make('key')->fontFamily('mono')->size('xs'),
                EstimatorForm::translated('name'),
                EstimatorForm::translated('unit'),
                TextColumn::make('latestPrice.price')->label('Latest price')->numeric(2),
                TextColumn::make('latestPrice.effective_on')->label('Since')->date(),
                TextColumn::make('placeholder')->label('')
                    ->state(fn (Material $record): ?string => $record->latestPrice?->is_placeholder ? 'PLACEHOLDER' : null)
                    ->badge()->color('danger'),
                TextColumn::make('vs_baseline')->label('vs active baseline')
                    ->state(fn (Material $record): ?string => self::changeVsBaseline($record)),
            ])
            ->recordActions([
                Action::make('recordPrice')
                    ->label("Record today's price")
                    ->authorize(fn (): bool => auth()->user()?->can('create', MaterialPrice::class) ?? false)
                    ->icon(Heroicon::OutlinedCurrencyDollar)
                    ->schema([
                        TextInput::make('price')->numeric()->required()->minValue(0.01)->step('0.01'),
                        TextInput::make('source_note')->maxLength(255),
                    ])
                    ->action(function (Material $record, array $data): void {
                        $record->prices()->create([
                            'price' => $data['price'],
                            'effective_on' => RateResolver::today()->toDateString(),
                            'source_note' => $data['source_note'] ?? null,
                            'is_placeholder' => false,
                            'recorded_by' => auth()->id(),
                        ]);
                        EstimatorForm::changed('material.price_recorded');
                        Notification::make()->success()->title('Price recorded')->send();
                    }),
                EditAction::make(),
            ]);
    }

    /** "+10.0 %" against the active version's baseline, or null. */
    public static function changeVsBaseline(Material $material): ?string
    {
        $latest = $material->latestPrice;
        $version = app(RateResolver::class)->for();
        $base = $version?->material_baseline[(string) $material->id] ?? $version?->material_baseline[$material->id] ?? null;
        if (! $latest instanceof MaterialPrice || ! $version instanceof RateVersion || $base === null || (string) $base === '0') {
            return null;
        }
        $now = BigDecimal::of($latest->getRawOriginal('price'));
        $baseline = BigDecimal::of((string) $base);
        $pct = $now->minus($baseline)->multipliedBy(100)->dividedBy($baseline, 1, RoundingMode::HalfUp);

        return ($pct->isPositive() ? '+' : '').$pct.' %';
    }

    public static function getRelations(): array
    {
        return [MaterialPricesRelationManager::class];
    }

    public static function getWidgets(): array
    {
        return [Widgets\MaterialPriceChart::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMaterials::route('/'),
            'create' => CreateMaterial::route('/create'),
            'edit' => EditMaterial::route('/{record}/edit'),
        ];
    }
}
