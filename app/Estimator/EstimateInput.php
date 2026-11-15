<?php

declare(strict_types=1);

namespace App\Estimator;

use App\Estimator\Contracts\EstimatorConfig;
use Illuminate\Validation\Rule;

/**
 * API contract for one calculation (BACKEND-PLAN 7.4). Built from the validated request array with
 * fromArray(); unknown keys are ignored. Numbers are kept as strings / ints and only become
 * BigDecimal inside the engine.
 */
final class EstimateInput
{
    public const PLOT_MODES = ['preset', 'custom_marla', 'custom_kanal', 'dimensions'];

    public const MARLA_MODES = ['standard', 'own'];

    /** Room limits from the UI (7.1). */
    public const ROOM_LIMITS = ['bedrooms' => 12, 'bathrooms' => 12, 'kitchens' => 4, 'living' => 6];

    /**
     * @param  array<string, int>  $rooms
     * @param  list<array{key: string, qty: string|null}>  $addons
     */
    public function __construct(
        public readonly string $package,
        public readonly string $plotMode,
        public readonly ?int $presetId,
        public readonly ?string $plotValue,
        public readonly ?string $lengthFt,
        public readonly ?string $widthFt,
        public readonly ?string $marlaMode,
        public readonly ?int $standardId,
        public readonly ?string $ownSqftPerMarla,
        public readonly int $floors,
        public readonly ?int $existingFloors,
        public readonly string $coveredPerFloorSqft,
        public readonly bool $mumtyEnabled = false,
        public readonly ?string $mumtyAreaSqft = null,
        public readonly bool $basementEnabled = false,
        public readonly ?string $basementAreaSqft = null,
        public readonly array $rooms = [],
        public readonly ?string $roofType = null,
        public readonly string $quality = 'standard',
        public readonly ?string $qualityNote = null,
        public readonly array $addons = [],
        public readonly ?string $otherRequirement = null,
        public readonly ?int $locationId = null,
        public readonly string $locale = 'en',
    ) {}

    /**
     * @param  array<string, mixed>  $data  the 7.4 JSON shape
     */
    public static function fromArray(array $data): self
    {
        $plot = is_array($data['plot'] ?? null) ? $data['plot'] : [];
        $standard = is_array($data['marla_standard'] ?? null) ? $data['marla_standard'] : [];
        $mumty = is_array($data['mumty'] ?? null) ? $data['mumty'] : [];
        $basement = is_array($data['basement'] ?? null) ? $data['basement'] : [];
        $rooms = is_array($data['rooms'] ?? null) ? $data['rooms'] : [];

        $addons = [];
        foreach ((array) ($data['addons'] ?? []) as $addon) {
            $key = is_array($addon) ? ($addon['key'] ?? null) : $addon;
            if (! is_string($key) || $key === '') {
                continue;
            }
            $addons[] = ['key' => $key, 'qty' => is_array($addon) ? self::num($addon['qty'] ?? null) : null];
        }

        $roomValues = [];
        foreach (array_keys(self::ROOM_LIMITS) as $room) {
            $roomValues[$room] = (int) ($rooms[$room] ?? 0);
        }

        return new self(
            package: (string) ($data['package'] ?? ''),
            plotMode: (string) ($plot['mode'] ?? 'preset'),
            presetId: self::int($plot['preset_id'] ?? null),
            plotValue: self::num($plot['value'] ?? null),
            lengthFt: self::num($plot['length_ft'] ?? null),
            widthFt: self::num($plot['width_ft'] ?? null),
            marlaMode: isset($standard['mode']) ? (string) $standard['mode'] : null,
            standardId: self::int($standard['standard_id'] ?? null),
            ownSqftPerMarla: self::num($standard['sqft_per_marla'] ?? null),
            floors: (int) ($data['floors'] ?? 1),
            existingFloors: self::int($data['existing_floors'] ?? null),
            coveredPerFloorSqft: self::num($data['covered_per_floor_sqft'] ?? null) ?? '0',
            mumtyEnabled: (bool) ($mumty['enabled'] ?? false),
            mumtyAreaSqft: self::num($mumty['area_sqft'] ?? null),
            basementEnabled: (bool) ($basement['enabled'] ?? false),
            basementAreaSqft: self::num($basement['area_sqft'] ?? null),
            rooms: $roomValues,
            roofType: isset($data['roof_type']) ? (string) $data['roof_type'] : null,
            quality: (string) ($data['quality'] ?? ''),
            qualityNote: isset($data['quality_note']) ? (string) $data['quality_note'] : null,
            addons: $addons,
            otherRequirement: isset($data['other_requirement']) ? (string) $data['other_requirement'] : null,
            locationId: self::int($data['location_id'] ?? null),
            locale: (string) ($data['locale'] ?? 'en'),
        );
    }

    /**
     * Validation rules for the 7.4 contract, shared by CalculateEstimateRequest (M7) and the admin test
     * calculator. Field messages stay Laravel's defaults unless the request overrides them.
     *
     * @return array<string, mixed>
     */
    public static function rules(EstimatorConfig $config, ?string $package = null): array
    {
        $isAdditionalFloor = $package === 'additional_floor';

        return [
            'package' => ['required', 'string', Rule::exists('project_packages', 'key')->where('is_active', true)],
            'plot' => ['required', 'array'],
            'plot.mode' => ['required', Rule::in(self::PLOT_MODES)],
            'plot.preset_id' => ['nullable', 'required_if:plot.mode,preset', 'integer', Rule::exists('plot_presets', 'id')->where('is_active', true)],
            'plot.value' => ['nullable', 'required_if:plot.mode,custom_marla,custom_kanal', 'numeric', 'gt:0'],
            'plot.length_ft' => ['nullable', 'required_if:plot.mode,dimensions', 'numeric', 'gt:0', 'max:2000'],
            'plot.width_ft' => ['nullable', 'required_if:plot.mode,dimensions', 'numeric', 'gt:0', 'max:2000'],
            'marla_standard' => ['nullable', 'array', 'required_unless:plot.mode,dimensions'],
            'marla_standard.mode' => ['nullable', 'required_unless:plot.mode,dimensions', Rule::in($config->allowCustomMarla() ? self::MARLA_MODES : ['standard'])],
            'marla_standard.standard_id' => ['nullable', 'required_if:marla_standard.mode,standard', 'integer', Rule::exists('marla_standards', 'id')->where('is_active', true)],
            'marla_standard.sqft_per_marla' => ['nullable', 'required_if:marla_standard.mode,own', 'numeric', 'gt:100', 'max:500'],
            'floors' => ['required', 'integer', 'min:1', 'max:'.$config->maxFloors()],
            'existing_floors' => $isAdditionalFloor
                ? ['required', 'integer', 'min:1', 'lt:floors']
                : ['prohibited'],
            'covered_per_floor_sqft' => ['required', 'numeric', 'gt:0', 'max:100000'],
            'mumty' => ['nullable', 'array'],
            'mumty.enabled' => ['nullable', 'boolean'],
            'mumty.area_sqft' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'basement' => ['nullable', 'array'],
            'basement.enabled' => ['nullable', 'boolean'],
            'basement.area_sqft' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'rooms' => ['nullable', 'array'],
            'rooms.bedrooms' => ['nullable', 'integer', 'min:0', 'max:'.self::ROOM_LIMITS['bedrooms']],
            'rooms.bathrooms' => ['nullable', 'integer', 'min:0', 'max:'.self::ROOM_LIMITS['bathrooms']],
            'rooms.kitchens' => ['nullable', 'integer', 'min:0', 'max:'.self::ROOM_LIMITS['kitchens']],
            'rooms.living' => ['nullable', 'integer', 'min:0', 'max:'.self::ROOM_LIMITS['living']],
            'roof_type' => ['nullable', 'string', 'max:30'],
            'quality' => ['required', 'string', Rule::exists('quality_tiers', 'key')->where('is_active', true)],
            'quality_note' => ['nullable', 'string', 'max:500'],
            'addons' => ['nullable', 'array', 'max:40'],
            'addons.*.key' => ['required', 'string', Rule::exists('addons', 'key')->where('is_active', true)],
            'addons.*.qty' => ['nullable', 'numeric', 'gt:0', 'max:100000'],
            'other_requirement' => ['nullable', 'string', 'max:255'],
            'location_id' => ['nullable', 'integer', Rule::exists('estimate_locations', 'id')->where('is_active', true)],
            'locale' => ['nullable', 'string', 'max:5'],
        ];
    }

    /** Selected add-on keys in input order, de-duplicated. @return list<string> */
    public function addonKeys(): array
    {
        return array_values(array_unique(array_map(fn (array $a): string => $a['key'], $this->addons)));
    }

    public function addonQty(string $key): ?string
    {
        foreach ($this->addons as $addon) {
            if ($addon['key'] === $key) {
                return $addon['qty'];
            }
        }

        return null;
    }

    /**
     * Array form for storage on the estimates row (input JSON).
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'package' => $this->package,
            'plot' => ['mode' => $this->plotMode, 'preset_id' => $this->presetId, 'value' => $this->plotValue,
                'length_ft' => $this->lengthFt, 'width_ft' => $this->widthFt],
            'marla_standard' => ['mode' => $this->marlaMode, 'standard_id' => $this->standardId,
                'sqft_per_marla' => $this->ownSqftPerMarla],
            'floors' => $this->floors,
            'existing_floors' => $this->existingFloors,
            'covered_per_floor_sqft' => $this->coveredPerFloorSqft,
            'mumty' => ['enabled' => $this->mumtyEnabled, 'area_sqft' => $this->mumtyAreaSqft],
            'basement' => ['enabled' => $this->basementEnabled, 'area_sqft' => $this->basementAreaSqft],
            'rooms' => $this->rooms,
            'roof_type' => $this->roofType,
            'quality' => $this->quality,
            'quality_note' => $this->qualityNote,
            'addons' => array_map(fn (array $a): array => array_filter($a, fn ($v) => $v !== null), $this->addons),
            'other_requirement' => $this->otherRequirement,
            'location_id' => $this->locationId,
            'locale' => $this->locale,
        ];
    }

    private static function num(mixed $value): ?string
    {
        if ($value === null || $value === '' || is_array($value) || is_bool($value)) {
            return null;
        }
        if (is_float($value)) {
            return Dec::str(Dec::of($value));
        }

        return trim((string) $value);
    }

    private static function int(mixed $value): ?int
    {
        if ($value === null || $value === '' || ! is_numeric($value)) {
            return null;
        }

        return (int) $value;
    }
}
