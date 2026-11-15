<?php

declare(strict_types=1);

use App\Estimator\MoneyFormatter;
use App\Estimator\Rounding;
use Brick\Math\BigDecimal;

// BACKEND-PLAN 16.2 tests 10, 12 and 13.

// Test 10
it('floors the min and ceils the max to the step', function (): void {
    $range = Rounding::totalRange(BigDecimal::of('5754000'), BigDecimal::of('6867000'), 50000, BigDecimal::of('5'));

    expect($range['min']->toInt())->toBe(5750000)
        ->and($range['max']->toInt())->toBe(6900000)
        ->and($range['widened'])->toBeFalse();
});

it('widens a range narrower than the minimum spread', function (): void {
    // 1,000,000 – 1,000,400 → ceil 1,050,000 already gives 5 %: no widening.
    $range = Rounding::totalRange(BigDecimal::of('1000000'), BigDecimal::of('1000400'), 50000, BigDecimal::of('5'));
    expect($range['max']->toInt())->toBe(1050000)->and($range['widened'])->toBeFalse();

    // 1,000,000 – 1,000,000 → 1,000,000 – 1,050,000 (5 % of 1,000,000, ceiled to 50,000).
    $range = Rounding::totalRange(BigDecimal::of('1000000'), BigDecimal::of('1000000'), 50000, BigDecimal::of('5'));
    expect($range['min']->toInt())->toBe(1000000)
        ->and($range['max']->toInt())->toBe(1050000)
        ->and($range['widened'])->toBeTrue();

    // 7 % spread on 2,000,000 → 2,140,000 ceiled to 2,150,000.
    $range = Rounding::totalRange(BigDecimal::of('2000000'), BigDecimal::of('2000000'), 50000, BigDecimal::of('7'));
    expect($range['max']->toInt())->toBe(2150000);
});

it('rounds per sq ft half up to the nearest 10', function (): void {
    expect(Rounding::perSqft(BigDecimal::of('5750000'), BigDecimal::of('2150'), 10))->toBe(2670)
        ->and(Rounding::perSqft(BigDecimal::of('6900000'), BigDecimal::of('2150'), 10))->toBe(3210)
        ->and(Rounding::perSqft(BigDecimal::of('2675'), BigDecimal::of('1'), 10))->toBe(2680) // exactly half → up
        ->and(Rounding::perSqft(BigDecimal::of('2674.99'), BigDecimal::of('1'), 10))->toBe(2670)
        ->and(Rounding::displayLine(BigDecimal::of('3966750')))->toBe(3967000)
        ->and(Rounding::displayLine(BigDecimal::of('3966499.99')))->toBe(3966000);
});

// Test 13
it('formats PKR with lakh/crore grouping', function (): void {
    $f = new MoneyFormatter('lakh');

    expect($f->format(5750000))->toBe('PKR 57,50,000')
        ->and($f->short(5750000))->toBe('≈ PKR 57.5 lakh')
        ->and($f->format(12500000))->toBe('PKR 1,25,00,000')
        ->and($f->short(12500000))->toBe('≈ PKR 1.25 crore')
        ->and($f->format(999))->toBe('PKR 999')
        ->and($f->format(100000))->toBe('PKR 1,00,000')
        ->and($f->formatRange(5750000, 6900000))->toBe('PKR 57,50,000 – 69,00,000')
        ->and($f->shortRange(5750000, 6900000))->toBe('≈ PKR 57.5 – 69 lakh')
        ->and($f->shortRange(9500000, 10500000))->toBe('≈ PKR 95 lakh – 1.05 crore');

    $intl = new MoneyFormatter('international');
    expect($intl->format(5750000))->toBe('PKR 5,750,000')
        ->and($intl->short(5750000))->toBe('≈ PKR 5.75 million');
});

// Test 12
arch('estimator uses BigDecimal, never floats')
    ->expect('App\Estimator')
    ->not->toUse(['floatval', 'round', 'floor', 'ceil', 'number_format', 'intdiv', 'fmod']);
