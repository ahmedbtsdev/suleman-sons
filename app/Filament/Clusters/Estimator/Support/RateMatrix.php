<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Estimator\Support;

use App\Enums\PriceMode;
use App\Enums\RateUnit;
use App\Models\ConstructionStage;
use App\Models\Material;
use App\Models\QualityTier;
use App\Models\RateLine;
use App\Models\RateVersion;
use App\Models\StageMaterialWeight;
use App\Rules\StageWeightsAtMostOne;
use App\Services\Estimator\MaterialIndexPreview;
use Brick\Math\BigDecimal;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\FusedGroup;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Illuminate\Support\Collection;

/**
 * The stage-rate matrix editor (BACKEND-PLAN 7.6): stages as rows, tiers as columns, a min/max pair
 * per cell and the unit per stage. Also the material weights matrix. State lives in the virtual form
 * keys "matrix" and "weights" (keys prefixed s{id} / t{id} / m{id} so Livewire never re-indexes them)
 * and is written back to rate_lines / stage_material_weights by save().
 */
final class RateMatrix
{
    /** @return Collection<int, ConstructionStage> */
    public static function stages(): Collection
    {
        return ConstructionStage::query()->where('is_active', true)->where('is_priced', true)->orderBy('sort')->get();
    }

    /** @return Collection<int, QualityTier> auto-priced tiers (Custom has no lines) */
    public static function tiers(): Collection
    {
        return QualityTier::query()->where('is_active', true)->where('price_mode', PriceMode::Auto->value)->orderBy('sort')->get();
    }

    /** @return list<Component> */
    public static function rateComponents(): array
    {
        $tiers = self::tiers();
        $components = [];
        foreach (self::stages() as $stage) {
            $cells = [
                Select::make("matrix.s{$stage->id}.unit")->label('Unit')
                    ->options(RateUnit::class)
                    ->default($stage->getRawOriginal('default_rate_unit'))
                    ->selectablePlaceholder(false),
            ];
            foreach ($tiers as $tier) {
                $cells[] = FusedGroup::make([
                    TextInput::make("matrix.s{$stage->id}.t{$tier->id}.min")->hiddenLabel()->placeholder('min')
                        ->numeric()->minValue(0)->maxValue(9999999999)->step('0.01'),
                    TextInput::make("matrix.s{$stage->id}.t{$tier->id}.max")->hiddenLabel()->placeholder('max')
                        ->numeric()->minValue(0)->maxValue(9999999999)->step('0.01')
                        ->gte("matrix.s{$stage->id}.t{$tier->id}.min"),
                ])->label((string) $tier->getTranslation('name', 'en'))->columns(2);
            }

            $components[] = Section::make((string) $stage->getTranslation('name', 'en'))
                ->description('PKR per unit, min – max')
                ->compact()
                ->schema([Grid::make(['default' => 1, 'md' => 2, 'xl' => $tiers->count() + 1])->schema($cells)]);
        }

        return $components;
    }

    /** @return list<Component> */
    public static function weightComponents(): array
    {
        $materials = Material::query()->orderBy('sort')->get();
        $components = [];
        foreach (self::stages() as $stage) {
            $cells = [];
            $stageName = (string) $stage->getTranslation('name', 'en');
            foreach ($materials->values() as $i => $material) {
                $input = TextInput::make("weights.s{$stage->id}.m{$material->id}")
                    ->label((string) $material->getTranslation('name', 'en'))
                    ->numeric()->minValue(0)->maxValue(1)->step('0.0001')->placeholder('0')
                    ->live(onBlur: true);
                if ($i === 0) {
                    // Phase 2 (track I): Σ ≤ 1 per stage is checked on save too, not only at activation.
                    $input->rule(fn ($livewire): StageWeightsAtMostOne => new StageWeightsAtMostOne(
                        (array) data_get($livewire, "data.weights.s{$stage->id}", []),
                        $stageName,
                    ));
                }
                $cells[] = $input;
            }
            $components[] = Section::make($stageName)
                ->description(fn ($livewire): string => 'Share of the stage cost that moves with each material (Σ ≤ 1). Σ now: '
                    .self::weightSum((array) data_get($livewire, "data.weights.s{$stage->id}", [])))
                ->compact()
                ->schema([Grid::make(['default' => 2, 'md' => max(1, $materials->count())])->schema($cells)]);
        }

        return $components;
    }

    /** @param array<array-key, mixed> $row m{materialId} => weight (blank and non-numeric cells count as 0) */
    public static function weightSum(array $row): BigDecimal
    {
        $sum = BigDecimal::zero();
        foreach ($row as $value) {
            if (is_numeric($value)) {
                $sum = $sum->plus(BigDecimal::of((string) $value));
            }
        }

        return $sum->strippedOfTrailingZeros();
    }

    /**
     * 7.5 step 7 baseline preview (Phase 2, track I): baseline vs today's price per material and the k_s
     * each stage would get today with the weights in the form.
     */
    public static function indexPreview(): Component
    {
        return Section::make('Baseline and index preview')
            ->description('k is what the engine would apply today if indexing were enabled (same code as the estimator).')
            ->schema([
                View::make('filament.estimator.material-index-preview')
                    ->viewData(fn ($livewire, ?RateVersion $record): array => [
                        'preview' => MaterialIndexPreview::build(
                            $record,
                            (array) data_get($livewire, 'data.weights', []),
                            data_get($livewire, 'data.index_cap'),
                            (bool) data_get($livewire, 'data.material_indexing_enabled', false),
                        ),
                    ]),
            ]);
    }

    /**
     * @return array{matrix: array<string, mixed>, weights: array<string, mixed>}
     */
    public static function fill(?RateVersion $version): array
    {
        $matrix = [];
        foreach (self::stages() as $stage) {
            $matrix["s{$stage->id}"] = ['unit' => $stage->getRawOriginal('default_rate_unit')];
        }
        $weights = [];

        if ($version !== null) {
            foreach ($version->rateLines()->get() as $line) {
                $key = "s{$line->construction_stage_id}";
                $matrix[$key]['unit'] = $line->getRawOriginal('unit');
                $matrix[$key]["t{$line->quality_tier_id}"] = [
                    'min' => $line->getRawOriginal('rate_min'),
                    'max' => $line->getRawOriginal('rate_max'),
                ];
            }
            foreach ($version->materialWeights()->get() as $weight) {
                $weights["s{$weight->construction_stage_id}"]["m{$weight->material_id}"] = $weight->getRawOriginal('weight');
            }
        }

        return ['matrix' => $matrix, 'weights' => $weights];
    }

    /**
     * Write the matrix back. Empty cells delete their line / weight.
     *
     * @param  array<string, mixed>  $matrix
     * @param  array<string, mixed>  $weights
     */
    public static function save(RateVersion $version, array $matrix, array $weights): void
    {
        foreach ($matrix as $stageKey => $row) {
            $stageId = (int) substr((string) $stageKey, 1);
            $unitState = $row['unit'] ?? RateUnit::SqftCovered;
            $unit = $unitState instanceof RateUnit ? $unitState->value : (string) $unitState;
            foreach ((array) $row as $tierKey => $cell) {
                if (! is_string($tierKey) || ! str_starts_with($tierKey, 't') || ! is_array($cell)) {
                    continue;
                }
                $tierId = (int) substr($tierKey, 1);
                $min = self::blankToNull($cell['min'] ?? null);
                $max = self::blankToNull($cell['max'] ?? null);
                $attributes = ['rate_version_id' => $version->id, 'construction_stage_id' => $stageId, 'quality_tier_id' => $tierId];

                if ($min === null && $max === null) {
                    RateLine::query()->where($attributes)->delete();

                    continue;
                }
                RateLine::query()->updateOrCreate($attributes, ['unit' => $unit, 'rate_min' => $min, 'rate_max' => $max]);
            }
            // The unit applies to the whole stage row.
            RateLine::query()->where('rate_version_id', $version->id)->where('construction_stage_id', $stageId)->update(['unit' => $unit]);
        }

        foreach ($weights as $stageKey => $row) {
            $stageId = (int) substr((string) $stageKey, 1);
            foreach ((array) $row as $materialKey => $value) {
                $materialId = (int) substr((string) $materialKey, 1);
                $attributes = ['rate_version_id' => $version->id, 'construction_stage_id' => $stageId, 'material_id' => $materialId];
                $value = self::blankToNull($value);
                if ($value === null || ! is_numeric($value) || BigDecimal::of($value)->isZero()) {
                    StageMaterialWeight::query()->where($attributes)->delete();

                    continue;
                }
                StageMaterialWeight::query()->updateOrCreate($attributes, ['weight' => $value]);
            }
        }
    }

    private static function blankToNull(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (string) $value;
    }
}
