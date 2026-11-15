<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Estimator\Pages;

use App\Enums\AddonInputType;
use App\Enums\EstimateSource;
use App\Estimator\Contracts\EstimatorConfig;
use App\Estimator\DefaultEstimatorConfig;
use App\Estimator\EstimateInput;
use App\Estimator\EstimateResult;
use App\Estimator\EstimatorEngine;
use App\Estimator\Exceptions\InvalidEstimateInput;
use App\Estimator\RateResolver;
use App\Filament\Clusters\Estimator\EstimatorCluster;
use App\Models\Addon;
use App\Models\EstimateLocation;
use App\Models\MarlaStandard;
use App\Models\PlotPreset;
use App\Models\ProjectPackage;
use App\Models\QualityTier;
use App\Models\RateVersion;
use App\Services\Estimator\EstimateRecorder;
use App\Support\Permissions;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Admin test calculator (BACKEND-PLAN 7.8): the public estimator inputs plus rate version (drafts
 * included), date and "pretend prices visible"; shows the full breakdown, the exact public JSON and
 * a two-version comparison. "Save as test estimate" stores source=admin_test (excluded from KPIs).
 *
 * @property-read Schema $form
 */
class TestCalculator extends Page
{
    protected static ?string $cluster = EstimatorCluster::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBeaker;

    protected static ?string $navigationLabel = 'Test calculator';

    protected static ?string $title = 'Test calculator';

    protected static ?int $navigationSort = 20;

    protected string $view = 'filament.estimator.test-calculator';

    /** Shield page permission View:TestCalculator (5.2: super_admin, admin, sales). */
    public static function canAccess(): bool
    {
        return auth()->user()?->checkPermissionTo(Permissions::page('TestCalculator')) ?? false;
    }

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    /** @var array<string, mixed>|null */
    public ?array $output = null;

    /** @var array<string, mixed>|null */
    public ?array $comparison = null;

    public function mount(): void
    {
        $this->form->fill($this->defaults());
    }

    /**
     * The 7.11 golden input (Example A) as the starting point.
     *
     * @return array<string, mixed>
     */
    public function defaults(): array
    {
        return [
            'package' => 'grey_structure',
            'plot_mode' => 'preset',
            'preset_id' => PlotPreset::query()->where('marla_count', '5.00')->where('is_kanal', false)->value('id'),
            'marla_mode' => 'standard',
            'standard_id' => MarlaStandard::query()->where('sqft_per_marla', '225.00')->value('id'),
            'floors' => 2,
            'covered_per_floor_sqft' => 1000,
            'mumty_enabled' => true,
            'mumty_area_sqft' => 150,
            'basement_enabled' => false,
            'bedrooms' => 4, 'bathrooms' => 4, 'kitchens' => 1, 'living' => 1,
            'roof_type' => 'Flat slab',
            'quality' => 'standard',
            'addons' => ['boundary_wall_gate'],
            'location_id' => EstimateLocation::query()->where('is_active', true)->orderBy('sort')->value('id'),
            'rate_version_id' => null,
            'date' => RateResolver::today()->toDateString(),
            'pretend_visible' => true,
            'compare_version_id' => null,
        ];
    }

    public function form(Schema $schema): Schema
    {
        $versions = fn (): array => RateVersion::query()->orderByDesc('effective_from')->get()
            ->mapWithKeys(fn (RateVersion $v) => [$v->id => $v->code.' · '.$v->status->getLabel().($v->is_verified ? '' : ' · PLACEHOLDER/unverified')])->all();

        return $schema->statePath('data')->components([
            Section::make('Calculation context')->columns(4)->schema([
                Select::make('rate_version_id')->label('Rate version')->options($versions)->placeholder('Active on the date'),
                DatePicker::make('date')->native(false)->required(),
                Toggle::make('pretend_visible')->label('Pretend prices visible')->inline(false),
                Select::make('compare_version_id')->label('Compare with version')->options($versions)->placeholder('No comparison'),
            ]),
            Section::make('1 · Project type and 2 · Plot')->columns(4)->schema([
                Select::make('package')->required()->options(fn (): array => ProjectPackage::query()->where('is_active', true)->orderBy('sort')->get()
                    ->mapWithKeys(fn (ProjectPackage $p) => [$p->key => $p->getTranslation('name', 'en')])->all())->live(),
                Select::make('plot_mode')->required()->live()->options([
                    'preset' => 'Preset', 'custom_marla' => 'Custom marla', 'custom_kanal' => 'Custom kanal', 'dimensions' => 'Length × width',
                ]),
                Select::make('preset_id')->label('Preset')->visible(fn (Get $get): bool => $get('plot_mode') === 'preset')
                    ->options(fn (): array => PlotPreset::query()->where('is_active', true)->orderBy('sort')->get()
                        ->mapWithKeys(fn (PlotPreset $p) => [$p->id => $p->getTranslation('label', 'en')])->all()),
                TextInput::make('plot_value')->label('Plot size')->numeric()
                    ->visible(fn (Get $get): bool => in_array($get('plot_mode'), ['custom_marla', 'custom_kanal'], true)),
                TextInput::make('length_ft')->label('Length (ft)')->numeric()->visible(fn (Get $get): bool => $get('plot_mode') === 'dimensions'),
                TextInput::make('width_ft')->label('Width (ft)')->numeric()->visible(fn (Get $get): bool => $get('plot_mode') === 'dimensions'),
                Select::make('marla_mode')->label('Marla standard')->live()->visible(fn (Get $get): bool => $get('plot_mode') !== 'dimensions')
                    ->options(['standard' => 'Society standard', 'own' => 'My own figure']),
                Select::make('standard_id')->label('Standard')
                    ->visible(fn (Get $get): bool => $get('plot_mode') !== 'dimensions' && $get('marla_mode') === 'standard')
                    ->options(fn (): array => MarlaStandard::query()->where('is_active', true)->orderBy('sort')->get()
                        ->mapWithKeys(fn (MarlaStandard $m) => [$m->id => $m->getTranslation('label', 'en')])->all()),
                TextInput::make('own_sqft_per_marla')->label('Sq ft per marla')->numeric()
                    ->visible(fn (Get $get): bool => $get('plot_mode') !== 'dimensions' && $get('marla_mode') === 'own'),
            ]),
            Section::make('3 · Building details')->columns(4)->schema([
                TextInput::make('floors')->numeric()->integer()->required()->minValue(1),
                TextInput::make('existing_floors')->label('Existing floors')->numeric()->integer()->minValue(1)
                    ->visible(fn (Get $get): bool => $get('package') === 'additional_floor')
                    ->helperText('Additional Floor only. The public JS sends floors − 1 (Q21).'),
                TextInput::make('covered_per_floor_sqft')->label('Covered per floor (sq ft)')->numeric()->required(),
                Select::make('roof_type')->options(['Flat slab' => 'Flat slab', 'Other' => 'Other']),
                Grid::make(4)->columnSpanFull()->schema([
                    Toggle::make('mumty_enabled')->label('Mumty')->live()->inline(false),
                    TextInput::make('mumty_area_sqft')->label('Mumty area')->numeric()->visible(fn (Get $get): bool => (bool) $get('mumty_enabled')),
                    Toggle::make('basement_enabled')->label('Basement')->live()->inline(false),
                    TextInput::make('basement_area_sqft')->label('Basement area')->numeric()->visible(fn (Get $get): bool => (bool) $get('basement_enabled')),
                ]),
                TextInput::make('bedrooms')->numeric()->integer()->minValue(0)->maxValue(12),
                TextInput::make('bathrooms')->numeric()->integer()->minValue(0)->maxValue(12),
                TextInput::make('kitchens')->numeric()->integer()->minValue(0)->maxValue(4),
                TextInput::make('living')->label('Living / TV lounge')->numeric()->integer()->minValue(0)->maxValue(6),
            ]),
            Section::make('4 · Quality and 5 · Additional requirements')->columns(4)->schema([
                Select::make('quality')->required()->options(fn (): array => QualityTier::query()->where('is_active', true)->orderBy('sort')->get()
                    ->mapWithKeys(fn (QualityTier $t) => [$t->key => $t->getTranslation('name', 'en')])->all()),
                Select::make('location_id')->label('Location')->options(fn (): array => EstimateLocation::query()->where('is_active', true)->orderBy('sort')->get()
                    ->mapWithKeys(fn (EstimateLocation $l) => [$l->id => $l->getTranslation('label', 'en')])->all()),
                TextInput::make('quality_note')->columnSpan(2),
                CheckboxList::make('addons')->columnSpanFull()->columns(4)->options(fn (): array => Addon::query()->where('is_active', true)
                    ->whereNotIn('key', ['mumty', 'basement'])->orderBy('sort')->get()
                    ->mapWithKeys(fn (Addon $a) => [$a->key => $a->getTranslation('name', 'en')])->all()),
                TextInput::make('addon_qty')->label('Quantity for quantity add-ons (e.g. solar kW)')->numeric()
                    ->visible(fn (): bool => Addon::query()->where('is_active', true)->where('input_type', AddonInputType::ToggleQty->value)->exists()),
            ]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('reset')->label('Load golden example A')->color('gray')
                ->action(function (): void {
                    $this->form->fill($this->defaults());
                    $this->calculate();
                }),
        ];
    }

    public function calculate(): void
    {
        $state = $this->form->getState();
        $input = $this->buildInput($state);
        if ($input === null) {
            return;
        }

        $date = CarbonImmutable::parse((string) ($state['date'] ?? RateResolver::today()->toDateString()), RateResolver::TIMEZONE);
        $version = filled($state['rate_version_id'] ?? null) ? RateVersion::query()->find($state['rate_version_id']) : null;

        try {
            $result = $this->engine()->calculate($input, $date, $version);
            $this->output = $this->present($result, (bool) ($state['pretend_visible'] ?? false));

            $this->comparison = null;
            if (filled($state['compare_version_id'] ?? null) && ($other = RateVersion::query()->find($state['compare_version_id'])) !== null) {
                $this->comparison = $this->compare($result, $this->engine()->calculate($input, $date, $other));
            }
        } catch (InvalidEstimateInput $e) {
            $this->addError('data.'.$e->field, $e->getMessage());
            Notification::make()->danger()->title('Input error')->body($e->getMessage())->send();
        }
    }

    public function saveAsTestEstimate(): void
    {
        $state = $this->form->getState();
        $input = $this->buildInput($state);
        if ($input === null) {
            return;
        }
        $date = CarbonImmutable::parse((string) ($state['date'] ?? RateResolver::today()->toDateString()), RateResolver::TIMEZONE);
        $version = filled($state['rate_version_id'] ?? null) ? RateVersion::query()->find($state['rate_version_id']) : null;
        $result = $this->engine()->calculate($input, $date, $version);

        $estimate = app(EstimateRecorder::class)->save($input, $result, EstimateSource::AdminTest,
            $result->pricesVisible($this->config()->showPrices()), null, ['created_by' => auth()->id()]);

        Notification::make()->success()->title('Saved test estimate '.$estimate->reference)->send();
    }

    /**
     * @param  array<string, mixed>  $state
     */
    private function buildInput(array $state): ?EstimateInput
    {
        $dimensions = ($state['plot_mode'] ?? null) === 'dimensions';
        $addons = array_map(fn (string $key): array => array_filter([
            'key' => $key,
            'qty' => Addon::query()->where('key', $key)->value('input_type') === AddonInputType::ToggleQty ? ($state['addon_qty'] ?? null) : null,
        ], fn ($v) => $v !== null), array_values((array) ($state['addons'] ?? [])));

        $payload = [
            'package' => $state['package'] ?? null,
            'plot' => [
                'mode' => $state['plot_mode'] ?? null,
                'preset_id' => ($state['plot_mode'] ?? null) === 'preset' ? ($state['preset_id'] ?? null) : null,
                'value' => $state['plot_value'] ?? null,
                'length_ft' => $dimensions ? ($state['length_ft'] ?? null) : null,
                'width_ft' => $dimensions ? ($state['width_ft'] ?? null) : null,
            ],
            'marla_standard' => $dimensions ? null : [
                'mode' => $state['marla_mode'] ?? null,
                'standard_id' => ($state['marla_mode'] ?? null) === 'standard' ? ($state['standard_id'] ?? null) : null,
                'sqft_per_marla' => ($state['marla_mode'] ?? null) === 'own' ? ($state['own_sqft_per_marla'] ?? null) : null,
            ],
            'floors' => $state['floors'] ?? null,
            'existing_floors' => ($state['package'] ?? null) === 'additional_floor' ? ($state['existing_floors'] ?? null) : null,
            'covered_per_floor_sqft' => $state['covered_per_floor_sqft'] ?? null,
            'mumty' => ['enabled' => (bool) ($state['mumty_enabled'] ?? false), 'area_sqft' => $state['mumty_area_sqft'] ?? null],
            'basement' => ['enabled' => (bool) ($state['basement_enabled'] ?? false), 'area_sqft' => $state['basement_area_sqft'] ?? null],
            'rooms' => [
                'bedrooms' => (int) ($state['bedrooms'] ?? 0), 'bathrooms' => (int) ($state['bathrooms'] ?? 0),
                'kitchens' => (int) ($state['kitchens'] ?? 0), 'living' => (int) ($state['living'] ?? 0),
            ],
            'roof_type' => $state['roof_type'] ?? null,
            'quality' => $state['quality'] ?? null,
            'quality_note' => $state['quality_note'] ?? null,
            'addons' => $addons,
            'location_id' => $state['location_id'] ?? null,
            'locale' => 'en',
        ];

        $validator = Validator::make($payload, EstimateInput::rules($this->config(), $payload['package']));
        try {
            $validator->validate();
        } catch (ValidationException $e) {
            foreach ($e->errors() as $field => $messages) {
                $this->addError('data.'.$field, $messages[0]);
            }
            Notification::make()->danger()->title('The input is not valid')
                ->body(collect($e->errors())->map(fn ($m, $f) => $f.': '.$m[0])->implode("\n"))->send();

            return null;
        }

        return EstimateInput::fromArray($payload);
    }

    /**
     * @return array<string, mixed>
     */
    private function present(EstimateResult $result, bool $pretendVisible): array
    {
        $config = $this->config();
        $visible = $pretendVisible ? $result->priced : $result->pricesVisible($config->showPrices());
        $public = ['estimate_token' => '(uuid)', 'reference' => '(SS-E-…)'] + $result->toPublicArray($config, $visible);

        return [
            'priced' => $result->priced,
            'partial' => $result->partial,
            'unpriced_reason' => $result->unpricedReason,
            'prices_visible_real' => $result->pricesVisible($config->showPrices()),
            'rate_version' => $result->rateVersionCode,
            'verified' => $result->rateVersionVerified,
            'placeholder' => $result->rateVersionPlaceholder,
            'total' => $result->totalMin === null ? null : ['min' => $result->totalMin, 'max' => $result->totalMax],
            'per_sqft' => $result->perSqftMin === null ? null : ['min' => $result->perSqftMin, 'max' => $result->perSqftMax],
            'money' => $result->money,
            'warnings' => $result->warnings,
            'breakdown' => $result->breakdown,
            'json' => json_encode($public, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function compare(EstimateResult $a, EstimateResult $b): array
    {
        $delta = fn (?int $x, ?int $y): ?int => $x === null || $y === null ? null : $y - $x;
        $stagesA = collect($a->money['stages'] ?? [])->keyBy('stage');
        $stagesB = collect($b->money['stages'] ?? [])->keyBy('stage');
        $stages = [];
        foreach ($stagesA->keys()->merge($stagesB->keys())->unique() as $key) {
            $stages[] = [
                'stage' => $key,
                'a' => $stagesA[$key] ?? null,
                'b' => $stagesB[$key] ?? null,
                'delta_min' => $delta($stagesA[$key]['min'] ?? null, $stagesB[$key]['min'] ?? null),
                'delta_max' => $delta($stagesA[$key]['max'] ?? null, $stagesB[$key]['max'] ?? null),
            ];
        }

        return [
            'a' => ['code' => $a->rateVersionCode, 'priced' => $a->priced, 'reason' => $a->unpricedReason, 'min' => $a->totalMin, 'max' => $a->totalMax, 'psf_min' => $a->perSqftMin, 'psf_max' => $a->perSqftMax],
            'b' => ['code' => $b->rateVersionCode, 'priced' => $b->priced, 'reason' => $b->unpricedReason, 'min' => $b->totalMin, 'max' => $b->totalMax, 'psf_min' => $b->perSqftMin, 'psf_max' => $b->perSqftMax],
            'delta' => [
                'min' => $delta($a->totalMin, $b->totalMin), 'max' => $delta($a->totalMax, $b->totalMax),
                'psf_min' => $delta($a->perSqftMin, $b->perSqftMin), 'psf_max' => $delta($a->perSqftMax, $b->perSqftMax),
            ],
            'stages' => $stages,
        ];
    }

    private function config(): EstimatorConfig
    {
        return app(EstimatorConfig::class);
    }

    private function engine(): EstimatorEngine
    {
        return new EstimatorEngine(DefaultEstimatorConfig::from($this->config()));
    }
}
