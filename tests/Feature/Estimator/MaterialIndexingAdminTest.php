<?php

declare(strict_types=1);

use App\Filament\Clusters\Estimator\Resources\Materials\Pages\EditMaterial;
use App\Filament\Clusters\Estimator\Resources\Materials\RelationManagers\MaterialPricesRelationManager;
use App\Filament\Clusters\Estimator\Resources\Materials\Widgets\MaterialPriceChart;
use App\Filament\Clusters\Estimator\Resources\RateVersions\Pages\CreateRateVersion;
use App\Filament\Clusters\Estimator\Resources\RateVersions\Pages\EditRateVersion;
use App\Models\ConstructionStage;
use App\Models\EstimateLocation;
use App\Models\Material;
use App\Models\MaterialPrice;
use App\Models\RateVersion;
use App\Models\StageMaterialWeight;
use App\Services\Estimator\MaterialIndexPreview;
use Database\Seeders\PlaceholderRatesSeeder;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\Unit\Estimator\Support\DbFixture;

// Phase 2 material indexing admin (track I): the weights-matrix tab (7.6), the 7.7 price chart, and
// material_indexing_enabled staying off by default. Golden example B itself is tests/Unit/Estimator.

beforeEach(function (): void {
    Carbon::setTestNow(Carbon::parse('2026-11-20 10:00:00', 'Asia/Karachi'));
    DbFixture::seedConfig();
    (new PlaceholderRatesSeeder)->run();
    $this->actingAs(staff('super_admin'));
    $this->red = (int) ConstructionStage::query()->where('key', 'red_structure')->value('id');
    $this->grey = (int) ConstructionStage::query()->where('key', 'grey_structure')->value('id');
    $this->steel = (int) Material::query()->where('key', 'steel')->value('id');
    $this->cement = (int) Material::query()->where('key', 'cement')->value('id');
});

afterEach(fn () => Carbon::setTestNow());

it('keeps material indexing off by default: column default, seeded version and new drafts', function (): void {
    expect(RateVersion::query()->where('code', 'RV-PLACEHOLDER')->value('material_indexing_enabled'))->toBeFalse();

    $bare = RateVersion::query()->create(['name' => 'Bare', 'code' => 'RV-BARE', 'status' => 'draft', 'effective_from' => '2027-01-01', 'storey_factors' => ['1' => '1.0']]);
    expect($bare->fresh()->material_indexing_enabled)->toBeFalse();

    Livewire::test(CreateRateVersion::class)
        ->assertSchemaStateSet(['material_indexing_enabled' => false])
        ->fillForm(['name' => 'Next', 'code' => 'RV-NEXT-1', 'effective_from' => '2027-02-01'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(RateVersion::query()->where('code', 'RV-NEXT-1')->value('material_indexing_enabled'))->toBeFalse();
});

it('saves the weights matrix of a draft and deletes cleared cells', function (): void {
    $draft = DbFixture::version(['code' => 'RV-W', 'effective_from' => '2026-12-01']);
    StageMaterialWeight::query()->create(['rate_version_id' => $draft->id, 'construction_stage_id' => $this->grey, 'material_id' => $this->cement, 'weight' => '0.2000']);

    Livewire::test(EditRateVersion::class, ['record' => $draft->getRouteKey()])
        ->assertSchemaStateSet(["weights.s{$this->grey}.m{$this->cement}" => '0.2000'])
        ->fillForm([
            'material_indexing_enabled' => true,
            "weights.s{$this->red}.m{$this->steel}" => '0.25',
            "weights.s{$this->red}.m{$this->cement}" => '0.15',
            "weights.s{$this->grey}.m{$this->cement}" => '',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $weights = StageMaterialWeight::query()->where('rate_version_id', $draft->id)->get();
    expect($weights)->toHaveCount(2)
        ->and($weights->firstWhere('material_id', $this->steel)->weight)->toBe('0.2500')
        ->and($weights->where('construction_stage_id', $this->grey))->toBeEmpty()
        ->and($draft->fresh()->material_indexing_enabled)->toBeTrue();
});

it('refuses to save weights that add up to more than 1 for a stage', function (): void {
    $draft = DbFixture::version(['code' => 'RV-W2', 'effective_from' => '2026-12-01']);
    $first = (int) Material::query()->orderBy('sort')->value('id');

    Livewire::test(EditRateVersion::class, ['record' => $draft->getRouteKey()])
        ->fillForm([
            "weights.s{$this->red}.m{$this->steel}" => '0.7',
            "weights.s{$this->red}.m{$this->cement}" => '0.5',
        ])
        ->call('save')
        ->assertHasFormErrors(["weights.s{$this->red}.m{$first}"]);

    expect(StageMaterialWeight::query()->where('rate_version_id', $draft->id)->count())->toBe(0);
});

it('previews the golden example B index: k_red = 1.0250 with steel +10 % and a 0.25 weight', function (): void {
    $version = DbFixture::version(['code' => 'RV-B', 'effective_from' => '2026-12-01', 'material_indexing_enabled' => true,
        'material_baseline' => [(string) $this->steel => '250000']]);
    MaterialPrice::query()->create(['material_id' => $this->steel, 'price' => '275000', 'effective_on' => '2026-11-20', 'is_placeholder' => true]);

    $preview = MaterialIndexPreview::build($version, ["s{$this->red}" => ["m{$this->steel}" => '0.25']], '0.25', true);
    $stages = collect($preview['stages'])->keyBy('key');
    $steel = collect($preview['materials'])->firstWhere('key', 'steel');

    expect($preview['baseline_source'])->toBe('snapshot')
        ->and($steel)->toMatchArray(['baseline' => '250000', 'current' => '275000', 'change' => '+10.0 %'])
        ->and($stages['red_structure']['k'])->toBe('1.0250')
        ->and($stages['red_structure']['sum'])->toBe('0.25')
        ->and($stages['grey_structure']['k'])->toBeNull()
        ->and($stages['foundation']['k'])->toBeNull();

    // The cap clamps: weight 1.0 × +10 % with a 5 % cap gives 1.0500.
    $capped = collect(MaterialIndexPreview::build($version, ["s{$this->red}" => ["m{$this->steel}" => '1']], '0.05', true)['stages'])->keyBy('key');
    expect($capped['red_structure']['k'])->toBe('1.0500')->and($capped['red_structure']['clamped'])->toBeTrue();

    // A draft without a snapshot previews against today's prices (k = 1 at activation).
    $draft = DbFixture::version(['code' => 'RV-C', 'effective_from' => '2026-12-01']);
    $fromToday = MaterialIndexPreview::build($draft, ["s{$this->red}" => ["m{$this->steel}" => '0.25']], null, false);
    expect($fromToday['baseline_source'])->toBe('current')
        ->and(collect($fromToday['stages'])->firstWhere('key', 'red_structure')['k'])->toBe('1.0000');
});

it('renders the weights tab with the live sum and the baseline preview', function (): void {
    $draft = DbFixture::version(['code' => 'RV-W3', 'effective_from' => '2026-12-01']);

    Livewire::test(EditRateVersion::class, ['record' => $draft->getRouteKey()])
        ->fillForm(["weights.s{$this->red}.m{$this->steel}" => '0.3'])
        ->assertSee('Baseline and index preview')
        ->assertSee('Σ now: 0.3')
        ->assertSee('k today');

    $this->get('/admin/estimator/rate-versions/'.$draft->id.'/edit')->assertOk()->assertSee('Baseline and index preview');
});

it('7.7: charts a material price history per location with the active baseline', function (): void {
    $steel = Material::query()->findOrFail($this->steel);
    $baseline = (string) RateVersion::query()->where('code', 'RV-PLACEHOLDER')->value('material_baseline')[(string) $this->steel];
    $lahore = EstimateLocation::query()->orderBy('sort')->skip(1)->first();
    MaterialPrice::query()->create(['material_id' => $steel->id, 'price' => '260000', 'effective_on' => '2026-11-10', 'is_placeholder' => true]);
    MaterialPrice::query()->create(['material_id' => $steel->id, 'price' => '270000', 'effective_on' => '2026-11-18', 'is_placeholder' => true]);
    MaterialPrice::query()->create(['material_id' => $steel->id, 'estimate_location_id' => $lahore->id, 'price' => '280000', 'effective_on' => '2026-11-18', 'is_placeholder' => true]);

    $series = MaterialPriceChart::series($steel);
    $labels = $series['labels'];
    $byLabel = collect($series['datasets'])->keyBy('label');

    expect($labels)->toContain('2026-11-10', '2026-11-18')
        ->and($labels)->toBe(collect($labels)->sort()->values()->all())
        ->and($byLabel['All locations']['data'][array_search('2026-11-18', $labels, true)])->toBe(270000.0)
        ->and($byLabel[$lahore->city]['data'][array_search('2026-11-18', $labels, true)])->toBe(280000.0)
        ->and($byLabel[$lahore->city]['data'][array_search('2026-11-10', $labels, true)])->toBeNull()
        ->and($byLabel['Active baseline']['data'][0])->toBe((float) $baseline);

    Livewire::test(MaterialPriceChart::class, ['record' => $steel])->assertOk()->assertSee('Price history');
    $this->get('/admin/estimator/materials/'.$steel->id.'/edit')->assertOk()->assertSeeLivewire(MaterialPriceChart::class);

    // Recording a price from the relation manager asks the chart to refresh.
    Livewire::test(MaterialPricesRelationManager::class, ['ownerRecord' => $steel, 'pageClass' => EditMaterial::class])
        ->callTableAction('create', data: ['price' => '290000', 'effective_on' => '2026-11-19'])
        ->assertHasNoTableActionErrors()
        ->assertDispatched(MaterialPriceChart::REFRESH_EVENT);
    expect(MaterialPriceChart::series($steel->fresh())['labels'])->toContain('2026-11-19');
});
