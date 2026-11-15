<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Filament\Clusters\Estimator\Resources\Materials\MaterialResource;
use App\Filament\Widgets\Concerns\UsesDashboardPeriod;
use App\Models\Material;
use App\Models\MaterialPrice;
use App\Support\Permissions as P;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

/**
 * BACKEND-PLAN 11 / 7.7 "Material price watch": the latest price per material, its date, the % change
 * versus the active rate version's baseline, and the % change over the dashboard period. Visible with
 * the estimator-config read permission (ViewAny:Material: super_admin, admin, sales).
 */
class MaterialPriceWatch extends TableWidget
{
    use UsesDashboardPeriod;

    protected static ?int $sort = 43;

    protected int|string|array $columnSpan = 'full';

    /** @var array<int, string|null>|null material id => price at the start of the period */
    private ?array $startPrices = null;

    public static function canView(): bool
    {
        return self::userCan(P::key('viewAny', 'Material'));
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Material price watch')
            ->description('PLACEHOLDER prices are invented for testing. Indexing only moves estimates when a rate version enables it.')
            ->query(fn (): Builder => Material::query()->with('latestPrice')->orderBy('sort')->orderBy('id'))
            ->paginated(false)
            ->emptyStateHeading('No materials yet')
            ->recordUrl(fn (Material $record): ?string => (self::currentUser()?->can('update', $record) ?? false)
                ? MaterialResource::getUrl('edit', ['record' => $record])
                : null)
            ->columns([
                TextColumn::make('name')->label('Material')
                    ->state(fn (Material $record): string => (string) $record->getTranslation('name', 'en')),
                TextColumn::make('unit')->label('Unit')
                    ->state(fn (Material $record): string => (string) $record->getTranslation('unit', 'en')),
                TextColumn::make('latestPrice.price')->label('Latest price (PKR)')->numeric(2)->placeholder('–'),
                TextColumn::make('latestPrice.effective_on')->label('Since')->date()->placeholder('–'),
                TextColumn::make('placeholder')->label('')
                    ->state(fn (Material $record): ?string => $record->latestPrice?->is_placeholder ? 'PLACEHOLDER' : null)
                    ->badge()->color('danger'),
                TextColumn::make('vs_baseline')->label('vs active baseline')->placeholder('–')
                    ->state(fn (Material $record): ?string => MaterialResource::changeVsBaseline($record))
                    ->color(fn (?string $state): string => self::trendColor($state)),
                TextColumn::make('vs_period')->label('Change in period')->placeholder('–')
                    ->state(fn (Material $record): ?string => $this->changeInPeriod($record))
                    ->color(fn (?string $state): string => self::trendColor($state)),
            ]);
    }

    /** "+4.0 %" from the price in force at the start of the period to the latest price, or null. */
    public function changeInPeriod(Material $material): ?string
    {
        $latest = $material->latestPrice;
        $start = $this->startPrices()[$material->id] ?? null;
        if (! $latest instanceof MaterialPrice || $start === null || BigDecimal::of($start)->isZero()) {
            return null;
        }

        $base = BigDecimal::of($start);
        $pct = BigDecimal::of($latest->getRawOriginal('price'))->minus($base)->multipliedBy(100)->dividedBy($base, 1, RoundingMode::HalfUp);

        return ($pct->isPositive() ? '+' : '').$pct.' %';
    }

    /** @return array<int, string|null> */
    private function startPrices(): array
    {
        if ($this->startPrices !== null) {
            return $this->startPrices;
        }

        $from = $this->period()->from->toDateString();

        return $this->startPrices = $this->cached('start-prices', function () use ($from): array {
            $out = [];
            foreach (Material::query()->pluck('id') as $id) {
                $out[(int) $id] = MaterialPrice::query()
                    ->where('material_id', $id)
                    ->whereDate('effective_on', '<=', $from)
                    ->orderByDesc('effective_on')->orderByDesc('id')
                    ->value('price');
            }

            return array_map(fn ($p): ?string => $p === null ? null : (string) $p, $out);
        });
    }

    private static function trendColor(?string $state): string
    {
        if ($state === null) {
            return 'gray';
        }

        return str_starts_with($state, '+') ? 'danger' : (str_starts_with($state, '-') ? 'success' : 'gray');
    }
}
