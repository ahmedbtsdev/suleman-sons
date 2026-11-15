<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Estimator\Resources\Materials\Widgets;

use App\Estimator\RateResolver;
use App\Models\Material;
use App\Models\MaterialPrice;
use App\Models\RateVersion;
use App\Support\Dashboard\ChartPalette;
use Filament\Widgets\ChartWidget;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\On;

/**
 * BACKEND-PLAN 7.7: line chart of a material's price over time on its edit page. One stepped series per
 * location ("All locations" plus any location-specific prices), and the active rate version's baseline
 * as a dashed reference line. Corrections show their corrected value (the history is append-only).
 */
class MaterialPriceChart extends ChartWidget
{
    public const REFRESH_EVENT = 'material-prices-changed';

    public ?Model $record = null;

    protected ?string $pollingInterval = null;

    protected ?string $maxHeight = '280px';

    protected int|string|array $columnSpan = 'full';

    public function getHeading(): string
    {
        return 'Price history';
    }

    public function getDescription(): ?string
    {
        return 'Recorded prices by date (PKR). The dashed line is the active rate version\'s baseline.';
    }

    protected function getType(): string
    {
        return 'line';
    }

    #[On(self::REFRESH_EVENT)]
    public function refreshChart(): void
    {
        $this->updateChartData();
    }

    protected function getData(): array
    {
        return $this->record instanceof Material ? self::series($this->record) : ['datasets' => [], 'labels' => []];
    }

    /**
     * @return array{labels: list<string>, datasets: list<array<string, mixed>>}
     */
    public static function series(Material $material): array
    {
        $prices = MaterialPrice::query()
            ->where('material_id', $material->getKey())
            ->with('location')
            ->orderBy('effective_on')->orderBy('id')
            ->get();

        $labels = $prices->map(fn (MaterialPrice $p): string => self::day($p))->unique()->sort()->values()->all();
        $index = array_flip($labels);

        $byLocation = $prices->groupBy(fn (MaterialPrice $p): string => $p->estimate_location_id === null ? 'all' : (string) $p->estimate_location_id);
        $datasets = [];
        $i = 0;
        foreach ($byLocation->sortKeys() as $key => $rows) {
            $data = array_fill(0, count($labels), null);
            foreach ($rows as $row) {
                // Several prices on one day: the last one recorded wins (same rule as the engine).
                $data[$index[self::day($row)]] = (float) $row->getRawOriginal('price');
            }
            $color = ChartPalette::color($i++);
            $first = $rows->first();
            $datasets[] = [
                'label' => $key === 'all' ? 'All locations' : (string) ($first?->location->city ?? 'Location #'.$key),
                'data' => $data,
                'borderColor' => $color,
                'backgroundColor' => $color,
                'stepped' => 'before',
                'spanGaps' => true,
                'fill' => false,
            ];
        }

        $baseline = self::activeBaseline($material);
        if ($baseline !== null && $labels !== []) {
            $datasets[] = [
                'label' => 'Active baseline',
                'data' => array_fill(0, count($labels), $baseline),
                'borderColor' => '#9ca3af',
                'backgroundColor' => '#9ca3af',
                'borderDash' => [6, 4],
                'pointRadius' => 0,
                'fill' => false,
            ];
        }

        return ['labels' => array_values($labels), 'datasets' => $datasets];
    }

    private static function day(MaterialPrice $price): string
    {
        return substr((string) $price->getRawOriginal('effective_on'), 0, 10);
    }

    private static function activeBaseline(Material $material): ?float
    {
        $version = app(RateResolver::class)->for();
        if (! $version instanceof RateVersion) {
            return null;
        }
        $baseline = (array) ($version->material_baseline ?? []);
        $value = $baseline[(string) $material->getKey()] ?? null;

        return $value === null ? null : (float) $value;
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => ['legend' => ['display' => true]],
            'scales' => ['y' => ['beginAtZero' => false]],
        ];
    }
}
