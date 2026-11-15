<?php

declare(strict_types=1);

use App\Estimator\AreaCalculator;
use App\Estimator\Dec;
use Brick\Math\BigDecimal;
use Tests\Unit\Estimator\Support\GoldenFixture;

// BACKEND-PLAN 16.2 test 1.

it('computes plot areas from marla, kanal, dimensions and own figures', function (): void {
    expect(Dec::str(AreaCalculator::plotAreaFromMarla(5, '225')))->toBe('1125')
        ->and(Dec::str(AreaCalculator::plotAreaFromMarla(5, '272.25')))->toBe('1361.25')
        ->and(Dec::str(AreaCalculator::plotAreaFromMarla(AreaCalculator::kanalToMarla(1), '225')))->toBe('4500')
        ->and(Dec::str(AreaCalculator::plotAreaFromMarla(AreaCalculator::kanalToMarla('2.5'), '272.25')))->toBe('13612.5')
        ->and(Dec::str(AreaCalculator::plotAreaFromDimensions(30, 60)))->toBe('1800')
        ->and(Dec::str(AreaCalculator::plotAreaFromMarla(7, 250)))->toBe('1750');
});

it('resolves the same plot areas through the engine input modes', function (array $override, string $area): void {
    $input = GoldenFixture::input($override);
    $areas = AreaCalculator::calculate($input, GoldenFixture::catalog(), BigDecimal::of('225'), BigDecimal::one());

    expect(Dec::str($areas->plotArea))->toBe($area);
})->with([
    '5 marla × 225' => [['plot' => ['mode' => 'preset', 'preset_id' => 2]], '1125'],
    '5 marla × 272.25' => [['marla_standard' => ['standard_id' => 2]], '1361.25'],
    '1 kanal preset × 225' => [['plot' => ['preset_id' => 5]], '4500'],
    'custom 2.5 kanal × 272.25' => [['plot' => ['mode' => 'custom_kanal', 'value' => 2.5], 'marla_standard' => ['standard_id' => 2]], '13612.5'],
    'dimensions 30 × 60' => [['plot' => ['mode' => 'dimensions', 'length_ft' => 30, 'width_ft' => 60], 'marla_standard' => null], '1800'],
    'own figure 250 × 7' => [['plot' => ['mode' => 'custom_marla', 'value' => 7], 'marla_standard' => ['mode' => 'own', 'standard_id' => null, 'sqft_per_marla' => 250]], '1750'],
]);

it('matches the site JS total() for random cases', function (): void {
    // JS: num(E.cov)*E.floors+(E.mumty?num(E.mumtyArea):0)+(E.basement?num(E.baseArea):0)
    $js = fn (int $cov, int $floors, bool $mumty, int $mumtyArea, bool $basement, int $baseArea): int => $cov * $floors + ($mumty ? $mumtyArea : 0) + ($basement ? $baseArea : 0);

    mt_srand(20261114);
    for ($i = 0; $i < 10; $i++) {
        $cov = mt_rand(300, 5000);
        $floors = mt_rand(1, 4);
        $mumty = (bool) mt_rand(0, 1);
        $mumtyArea = mt_rand(0, 400);
        $basement = (bool) mt_rand(0, 1);
        $baseArea = mt_rand(0, 5000);

        $input = GoldenFixture::input([
            'floors' => $floors,
            'covered_per_floor_sqft' => $cov,
            'mumty' => ['enabled' => $mumty, 'area_sqft' => $mumtyArea],
            'basement' => ['enabled' => $basement, 'area_sqft' => $baseArea],
        ]);
        $areas = AreaCalculator::calculate($input, GoldenFixture::catalog(), BigDecimal::of('225'), BigDecimal::one());

        expect($areas->total->toInt())->toBe($js($cov, $floors, $mumty, $mumtyArea, $basement, $baseArea))
            ->and(AreaCalculator::totalCovered($cov, $floors, $mumty ? $mumtyArea : 0, $basement ? $baseArea : 0)->toInt())
            ->toBe($js($cov, $floors, $mumty, $mumtyArea, $basement, $baseArea));
    }
});

it('uses the reference marla size for per-marla values in dimensions mode', function (): void {
    $input = GoldenFixture::input(['plot' => ['mode' => 'dimensions', 'length_ft' => 30, 'width_ft' => 60], 'marla_standard' => null]);
    $areas = AreaCalculator::calculate($input, GoldenFixture::catalog(), BigDecimal::of('225'), BigDecimal::one());

    expect($areas->marlaCount)->toBeNull()
        ->and(Dec::str($areas->marlaEff))->toBe('8');
});
