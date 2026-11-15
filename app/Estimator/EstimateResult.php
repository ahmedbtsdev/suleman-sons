<?php

declare(strict_types=1);

namespace App\Estimator;

use App\Estimator\Contracts\EstimatorConfig;

/**
 * Output of EstimatorEngine (BACKEND-PLAN 7.5 / 12.6).
 *
 * Money is always computed internally when priced (internal_* columns on the estimate row); the
 * public array (toPublicArray) omits every money key unless prices are visible (7.5 step 13).
 */
final class EstimateResult
{
    /**
     * @param  array<string, int|float|string|list<string>|null>  $areas  API "areas" block
     * @param  list<array<string, mixed>>  $scope  API "scope" block
     * @param  list<array<string, mixed>>  $addons  add-on lines with internal status and money
     * @param  list<string>  $warnings
     * @param  array<string, mixed>|null  $money  full money block (null when not priced)
     * @param  array<string, mixed>  $breakdown  every intermediate value, for staff audit
     */
    public function __construct(
        public readonly bool $priced,
        public readonly bool $partial,
        public readonly ?string $unpricedReason,
        public readonly array $areas,
        public readonly array $scope,
        public readonly array $addons,
        public readonly array $warnings,
        public readonly ?array $money,
        public readonly array $breakdown,
        public readonly Areas $areaValues,
        public readonly ?int $rateVersionId = null,
        public readonly ?string $rateVersionCode = null,
        public readonly bool $rateVersionVerified = false,
        public readonly bool $rateVersionPlaceholder = false,
        public readonly ?int $totalMin = null,
        public readonly ?int $totalMax = null,
        public readonly ?int $perSqftMin = null,
        public readonly ?int $perSqftMax = null,
        public readonly ?int $packageId = null,
        public readonly ?int $tierId = null,
        public readonly ?int $locationId = null,
    ) {}

    /** 7.5 step 13: show_prices AND version verified AND priced. */
    public function pricesVisible(bool $showPrices): bool
    {
        return $showPrices && $this->rateVersionVerified && $this->priced;
    }

    /**
     * Public API body (12.6) without estimate_token / reference, which the controller adds.
     *
     * @return array<string, mixed>
     */
    public function toPublicArray(EstimatorConfig $config, ?bool $pricesVisible = null): array
    {
        $visible = $pricesVisible ?? $this->pricesVisible($config->showPrices());

        $body = [
            'priced' => $this->priced,
            'partial' => $this->partial,
            'prices_visible' => $visible,
        ];
        if (! $this->priced) {
            $body['unpriced_reason'] = $this->unpricedReason;
        }
        $body['areas'] = $this->areas;
        $body['scope'] = $this->scope;
        $body['addons'] = array_map(fn (array $line): array => [
            'key' => $line['key'],
            'name' => $line['name'],
            'status' => 'selected',
        ], $this->addons);
        $body['warnings'] = $this->warnings;

        if ($visible && $this->money !== null) {
            $money = $this->money;
            $money['rounding_note'] = $config->roundingNoteText();
            $body['money'] = $money;
        } else {
            $body['request_quote_message'] = $config->requestQuoteMessage();
        }
        $body['disclaimer'] = $config->disclaimerText();

        return $body;
    }
}
