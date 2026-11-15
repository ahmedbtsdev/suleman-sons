<?php

declare(strict_types=1);

use App\Services\Leads\PhoneNormalizer;
use App\Services\Spam\SpamGuard;

// Test 53 (spam part): Urdu script and Roman Urdu never raise the score; Cyrillic-heavy text does. Plus 8.5 phones.

it('53: gives Urdu script and Roman Urdu details a script score of 0, and raises it for Cyrillic', function (): void {
    $guard = new SpamGuard;

    $urdu = $guard->score(['name' => 'احمد خان', 'details' => 'مجھے پانچ مرلے کا گھر بنوانا ہے', 'form_elapsed_ms' => 9000]);
    $roman = $guard->score(['name' => 'Ahmed', 'details' => 'Mujhe 5 marla ka ghar banwana hai, grey structure chahiye.', 'form_elapsed_ms' => 9000]);
    $mixed = $guard->score(['details' => 'Plot 5 marla. مجھے گھر بنوانا ہے۔ Contact after Asr.', 'form_elapsed_ms' => 9000]);
    $cyrillic = $guard->score(['details' => 'Купить дешевые ссылки для вашего сайта прямо сейчас', 'form_elapsed_ms' => 9000]);

    expect($urdu['score'])->toBe(0)
        ->and($roman['score'])->toBe(0)
        ->and($mixed['score'])->toBe(0)
        ->and($guard->unexpectedScriptRatio('مجھے پانچ مرلے کا گھر بنوانا ہے'))->toBe(0.0)
        ->and($cyrillic['score'])->toBeGreaterThanOrEqual(5)
        ->and($cyrillic['reasons'])->toContain('script:mostly_unexpected');
});

it('scores many URLs, and a missing timing value adds 2 without being spam on its own', function (): void {
    $guard = new SpamGuard;
    $links = $guard->score(['details' => 'see http://a.example http://b.example www.c.example https://d.example', 'form_elapsed_ms' => 9000]);
    $noTiming = $guard->score(['details' => 'Ghar banwana hai', 'form_elapsed_ms' => null]);

    expect($links['score'])->toBe(SpamGuard::POINTS_MANY_URLS)
        ->and($noTiming['score'])->toBe(2)
        ->and($noTiming['score'])->toBeLessThan(5);
});

it('normalizes Pakistani mobile numbers to E.164 (8.5)', function (string $input, ?string $e164): void {
    expect(PhoneNormalizer::toE164($input))->toBe($e164);
})->with([
    ['03001234567', '+923001234567'],
    ['0300 1234567', '+923001234567'],
    ['0300-123-4567', '+923001234567'],
    ['+923001234567', '+923001234567'],
    ['923001234567', '+923001234567'],
    ['00923001234567', '+923001234567'],
    ['04231234567', null],
    ['0300123456', null],
    ['+44 7700 900123', null],
]);
