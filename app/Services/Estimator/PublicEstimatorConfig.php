<?php

declare(strict_types=1);

namespace App\Services\Estimator;

use App\Enums\AddonInputType;
use App\Enums\AddonStep;
use App\Estimator\Contracts\EstimatorConfig;
use App\Estimator\EstimatorEngine;
use App\Estimator\RateResolver;
use App\Models\Addon;
use App\Models\EstimateLocation;
use App\Models\MarlaStandard;
use App\Models\PlotPreset;
use App\Models\ProjectPackage;
use App\Models\QualityTier;
use App\Services\Content\ContentVersion;
use Illuminate\Support\Facades\Cache;

/**
 * Body of GET /api/v1/estimator/config (12.6). Only active options, public texts and the
 * prices_visible flag (show_prices AND the version in force is client-verified, 7.9). Never any rate
 * figure. Cached per locale and content version (12.3): any config change bumps the version.
 */
final class PublicEstimatorConfig
{
    /** Roof options from the source estimator (step 3 tiles). */
    public const ROOF_TYPES = ['Flat slab', 'Other'];

    public function __construct(private readonly EstimatorConfig $config) {}

    /**
     * @return array<string, mixed>
     */
    public function build(string $locale = 'en'): array
    {
        $version = ContentVersion::current();

        return Cache::remember("api:v1:estimator-config:{$locale}:v{$version}", now()->addDays(7), fn (): array => $this->fresh($locale, $version));
    }

    /**
     * @return array<string, mixed>
     */
    public function fresh(string $locale, int $contentVersion): array
    {
        $rateVersion = app(RateResolver::class)->for();
        $t = fn ($model, string $attr): string => (string) $model->getTranslation($attr, $locale, true);

        $addons = Addon::query()->where('is_active', true)->orderBy('sort')->get();
        $toggle = fn (Addon $a): array => array_filter([
            'key' => $a->key,
            'label' => $t($a, 'name'),
            'has_area' => self::inputType($a) === AddonInputType::ToggleArea->value ? true : null,
            'has_qty' => self::inputType($a) === AddonInputType::ToggleQty->value ? true : null,
            'unit_label' => self::inputType($a) === AddonInputType::ToggleQty->value ? $a->unit_label : null,
            'has_text' => $a->key === 'other' ? true : null,
        ], fn ($v) => $v !== null);

        return [
            'content_version' => $contentVersion,
            'prices_visible' => $this->config->showPrices() && $rateVersion !== null && (bool) $rateVersion->is_verified,
            'rate_version' => $rateVersion === null ? null : [
                'code' => $rateVersion->code,
                'effective_from' => $rateVersion->effective_from?->toDateString(),
                'verified' => (bool) $rateVersion->is_verified,
            ],
            'packages' => ProjectPackage::query()->where('is_active', true)->orderBy('sort')->get()
                ->map(fn (ProjectPackage $p): array => [
                    'key' => $p->key,
                    'name' => $t($p, 'name'),
                    'price_mode' => self::value($p->price_mode),
                    'finishing_display' => self::value($p->finishing_display),
                    'grey_display' => self::value($p->grey_display),
                    'enquiry_type' => $p->enquiry_type,
                    'construction_type_label' => (string) $p->construction_type_label,
                ])->values()->all(),
            'plot_presets' => PlotPreset::query()->where('is_active', true)->orderBy('sort')->get()
                ->map(fn (PlotPreset $p): array => array_filter([
                    'id' => $p->id,
                    'label' => $t($p, 'label'),
                    'marla' => self::number((string) $p->marla_count),
                    'is_kanal' => $p->is_kanal ? true : null,
                ], fn ($v) => $v !== null))->values()->all(),
            'marla_standards' => MarlaStandard::query()->where('is_active', true)->orderBy('sort')->get()
                ->map(fn (MarlaStandard $s): array => [
                    'id' => $s->id,
                    'sqft' => self::number((string) $s->sqft_per_marla),
                    'label' => $t($s, 'label'),
                ])->values()->all(),
            'allow_custom_marla' => $this->config->allowCustomMarla(),
            'max_floors' => $this->config->maxFloors(),
            'floor_names' => array_slice(EstimatorEngine::FLOOR_NAMES, 0, $this->config->maxFloors()),
            'coverage_suggestion_pct' => $this->config->coverageSuggestionPct(),
            'quality_tiers' => QualityTier::query()->where('is_active', true)->orderBy('sort')->get()
                ->map(fn (QualityTier $q): array => [
                    'key' => $q->key,
                    'name' => $t($q, 'name'),
                    'price_mode' => self::value($q->price_mode),
                    'swatches' => array_map(fn (array $s): array => [
                        'background' => (string) ($s['css_background'] ?? $s['background'] ?? ''),
                        'label' => (string) ($s['label'] ?? ''),
                    ], (array) ($q->swatches ?? [])),
                ])->values()->all(),
            'building_toggles' => $addons->filter(fn (Addon $a): bool => self::value($a->step) === AddonStep::BuildingDetails->value)
                ->map($toggle)->values()->all(),
            'extras' => $addons->filter(fn (Addon $a): bool => self::value($a->step) === AddonStep::AdditionalRequirements->value)
                ->map($toggle)->values()->all(),
            'roof_types' => self::ROOF_TYPES,
            'locations' => EstimateLocation::query()->where('is_active', true)->orderBy('sort')->get()
                ->map(fn (EstimateLocation $l): array => ['id' => $l->id, 'label' => $t($l, 'label')])->values()->all(),
            'texts' => [
                'disclaimer' => $this->config->disclaimerText(),
                'request_quote_message' => $this->config->requestQuoteMessage(),
            ],
        ];
    }

    private static function inputType(Addon $addon): string
    {
        return self::value($addon->input_type);
    }

    private static function value(mixed $value): string
    {
        return $value instanceof \BackedEnum ? (string) $value->value : (string) $value;
    }

    /** "5.00" → 5, "272.25" → 272.25 (JSON number, no float arithmetic involved). */
    private static function number(string $decimal): int|float
    {
        $trimmed = rtrim(rtrim($decimal, '0'), '.');

        return str_contains($trimmed, '.') ? (float) $trimmed : (int) $trimmed;
    }
}
