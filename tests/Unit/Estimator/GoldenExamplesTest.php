<?php

declare(strict_types=1);

use Tests\Unit\Estimator\Support\GoldenFixture;

// BACKEND-PLAN 16.2 tests 2 and 3: golden examples 7.11 (exact values).

function stageBreakdown(array $breakdown, string $stage): array
{
    return collect($breakdown['stages'])->firstWhere('stage', $stage);
}

it('reproduces golden example A exactly (indexing off)', function (): void {
    $result = GoldenFixture::engine()->compute(GoldenFixture::input(), GoldenFixture::catalog());
    $b = $result->breakdown;

    expect($result->priced)->toBeTrue()
        ->and($result->partial)->toBeFalse()
        ->and($b['areas'])->toMatchArray(['A' => '1125', 'SUP' => '2150', 'T' => '2150', 'T_new' => '2150', 'G' => '1000'])
        ->and(stageBreakdown($b, 'foundation'))->toMatchArray(['Q' => '1000', 'min' => '500000', 'max' => '600000'])
        ->and(stageBreakdown($b, 'red_structure'))->toMatchArray(['Q' => '2150', 'min' => '3870000', 'max' => '4515000'])
        ->and(stageBreakdown($b, 'grey_structure'))->toMatchArray(['Q' => '2150', 'min' => '860000', 'max' => '1075000'])
        ->and($b['stages_sum'])->toBe(['min' => '5230000', 'max' => '6190000'])
        ->and($b['addons_sum'])->toBe(['min' => '250000', 'max' => '350000'])
        ->and($b['subtotal'])->toBe(['min' => '5480000', 'max' => '6540000'])
        ->and($b['contingency'])->toMatchArray(['min' => '274000', 'max' => '327000'])
        ->and($b['total_unrounded'])->toBe(['min' => '5754000', 'max' => '6867000'])
        ->and($b['rounding']['widened'])->toBeFalse()
        ->and($result->totalMin)->toBe(5_750_000)
        ->and($result->totalMax)->toBe(6_900_000)
        ->and($result->perSqftMin)->toBe(2670)
        ->and($result->perSqftMax)->toBe(3210);

    $money = $result->money;
    expect($money['stages'])->toBe([
        ['stage' => 'foundation', 'name' => 'Foundation', 'min' => 500000, 'max' => 600000],
        ['stage' => 'red_structure', 'name' => 'Red Structure', 'min' => 3870000, 'max' => 4515000],
        ['stage' => 'grey_structure', 'name' => 'Grey Structure', 'min' => 860000, 'max' => 1075000],
    ])
        ->and($money['structure_total'])->toBe(['min' => 5230000, 'max' => 6190000])
        ->and($money['finishing_total'])->toBeNull()
        ->and($money['addons_total'])->toBe(['min' => 250000, 'max' => 350000])
        ->and($money['contingency'])->toBe(['pct' => 5, 'min' => 274000, 'max' => 327000])
        ->and($money['tax'])->toBeNull()
        ->and($money['total'])->toBe([
            'min' => 5750000, 'max' => 6900000,
            'formatted' => 'PKR 57,50,000 – 69,00,000',
            'formatted_short' => '≈ PKR 57.5 – 69 lakh',
            'label' => null,
        ])
        ->and($money['per_sqft'])->toBe(['min' => 2670, 'max' => 3210])
        ->and($money['excludes'])->toBe([])
        ->and($money['rate_version'])->toBe('RV-TEST');
});

it('reproduces golden example B exactly (material index +2.5 % on red only)', function (): void {
    $result = GoldenFixture::engine()->compute(GoldenFixture::input(), GoldenFixture::catalogB());
    $b = $result->breakdown;

    expect(stageBreakdown($b, 'red_structure'))->toMatchArray(['k_s' => '1.025', 'min' => '3966750', 'max' => '4627875'])
        ->and(stageBreakdown($b, 'foundation')['k_s'])->toBe('1')
        ->and(stageBreakdown($b, 'grey_structure')['k_s'])->toBe('1')
        ->and($b['stages_sum'])->toBe(['min' => '5326750', 'max' => '6302875'])
        ->and($b['subtotal'])->toBe(['min' => '5576750', 'max' => '6652875'])
        ->and($b['contingency'])->toMatchArray(['min' => '278837.5', 'max' => '332643.75'])
        ->and($b['total_unrounded'])->toBe(['min' => '5855587.5', 'max' => '6985518.75'])
        ->and($result->totalMin)->toBe(5_850_000)
        ->and($result->totalMax)->toBe(7_000_000)
        ->and($result->perSqftMin)->toBe(2720)
        ->and($result->perSqftMax)->toBe(3260);
});
