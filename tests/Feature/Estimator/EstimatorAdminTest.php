<?php

declare(strict_types=1);

use App\Enums\RateVersionStatus;
use App\Filament\Clusters\Estimator\Pages\TestCalculator;
use App\Filament\Clusters\Estimator\Resources\Materials\Pages\EditMaterial;
use App\Filament\Clusters\Estimator\Resources\Materials\RelationManagers\MaterialPricesRelationManager;
use App\Filament\Clusters\Estimator\Resources\RateVersions\Pages\CreateRateVersion;
use App\Filament\Clusters\Estimator\Resources\RateVersions\Pages\EditRateVersion;
use App\Models\ConstructionStage;
use App\Models\Estimate;
use App\Models\Material;
use App\Models\QualityTier;
use App\Models\RateLine;
use App\Models\RateVersion;
use Database\Seeders\PlaceholderRatesSeeder;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\Unit\Estimator\Support\DbFixture;

// M6 acceptance: estimator config admin, matrix editor, activation guard, test calculator.

beforeEach(function (): void {
    Carbon::setTestNow(Carbon::parse('2026-11-20 10:00:00', 'Asia/Karachi'));
    DbFixture::seedConfig();
    (new PlaceholderRatesSeeder)->run();
    $this->actingAs(staff('super_admin'));
});

afterEach(fn () => Carbon::setTestNow());

it('renders every estimator resource and the test calculator', function (string $path): void {
    $this->get('/admin/estimator/'.$path)->assertOk();
})->with([
    'project-packages', 'quality-tiers', 'plot-presets', 'marla-standards', 'estimate-locations',
    'addons', 'rate-versions', 'rate-versions/create', 'materials', 'test-calculator',
]);

it('renders the rate version edit page with the PLACEHOLDER banner and the material edit page', function (): void {
    $version = RateVersion::query()->where('code', 'RV-PLACEHOLDER')->firstOrFail();
    $this->get('/admin/estimator/rate-versions/'.$version->id.'/edit')
        ->assertOk()
        ->assertSee('PLACEHOLDER rates: not verified by client')
        ->assertSee('Read-only');

    $material = Material::query()->where('key', 'steel')->firstOrFail();
    $this->get('/admin/estimator/materials/'.$material->id.'/edit')->assertOk();
    Livewire::test(MaterialPricesRelationManager::class, ['ownerRecord' => $material, 'pageClass' => EditMaterial::class])
        ->assertCanSeeTableRecords($material->prices);
});

it('reproduces golden example A in the test calculator', function (): void {
    Livewire::test(TestCalculator::class)
        ->call('calculate')
        ->assertHasNoErrors()
        ->assertSet('output.rate_version', 'RV-PLACEHOLDER')
        ->assertSet('output.total', ['min' => 5_750_000, 'max' => 6_900_000])
        ->assertSet('output.per_sqft', ['min' => 2670, 'max' => 3210])
        ->assertSet('output.money.contingency.min', 274_000)
        ->assertSet('output.money.contingency.max', 327_000)
        ->assertSee('PKR 57,50,000 – 69,00,000');
});

it('compares two versions and saves a test estimate', function (): void {
    $placeholder = RateVersion::query()->where('code', 'RV-PLACEHOLDER')->firstOrFail();
    $draft = DbFixture::version(['code' => 'RV-DRAFT', 'contingency_pct' => '10.00']);

    Livewire::test(TestCalculator::class)
        ->set('data.compare_version_id', $draft->id)
        ->call('calculate')
        ->assertSet('comparison.a.code', 'RV-PLACEHOLDER')
        ->assertSet('comparison.b.code', 'RV-DRAFT')
        ->call('saveAsTestEstimate');

    $estimate = Estimate::query()->sole();
    expect($estimate->source->value)->toBe('admin_test')
        ->and($estimate->rate_version_id)->toBe($placeholder->id)
        ->and($estimate->internal_total_min_pkr)->toBe(5_750_000)
        ->and($estimate->internal_total_max_pkr)->toBe(6_900_000)
        ->and($estimate->prices_visible)->toBeFalse()
        ->and($estimate->reference)->toMatch('/^SS-E-2026-\d{6}$/');
});

it('blocks activating a version with a missing rate line with a clear message', function (): void {
    $draft = DbFixture::version(['code' => 'RV-NEXT', 'effective_from' => '2026-12-01']);
    RateLine::query()->where('rate_version_id', $draft->id)
        ->where('construction_stage_id', ConstructionStage::query()->where('key', 'finishing')->value('id'))
        ->where('quality_tier_id', QualityTier::query()->where('key', 'luxury')->value('id'))
        ->delete();

    Livewire::test(EditRateVersion::class, ['record' => $draft->getRouteKey()])
        ->callAction('activate')
        ->assertNotified('This version cannot be activated');

    expect($draft->fresh()->status)->toBe(RateVersionStatus::Draft);
});

it('edits the stage-rate matrix of a draft and activates it', function (): void {
    $draft = DbFixture::version(['code' => 'RV-NEXT', 'effective_from' => '2026-12-01']);
    $red = ConstructionStage::query()->where('key', 'red_structure')->value('id');
    $standard = QualityTier::query()->where('key', 'standard')->value('id');

    Livewire::test(EditRateVersion::class, ['record' => $draft->getRouteKey()])
        ->assertSchemaStateSet(["matrix.s{$red}.t{$standard}.min" => '1800.00'])
        ->fillForm(["matrix.s{$red}.t{$standard}.min" => '1850', "matrix.s{$red}.t{$standard}.max" => '2150'])
        ->call('save')
        ->assertHasNoFormErrors()
        ->callAction('activate');

    $line = RateLine::query()->where(['rate_version_id' => $draft->id, 'construction_stage_id' => $red, 'quality_tier_id' => $standard])->sole();
    expect($line->rate_min)->toBe('1850.00')
        ->and($line->rate_max)->toBe('2150.00')
        ->and($draft->fresh()->status)->toBe(RateVersionStatus::Active)
        ->and(RateVersion::query()->where('code', 'RV-PLACEHOLDER')->value('effective_to')?->toDateString())->toBe('2026-11-30');
});

it('creates a draft version with its matrix and refuses to edit an active one', function (): void {
    $red = ConstructionStage::query()->where('key', 'red_structure')->value('id');
    $economy = QualityTier::query()->where('key', 'economy')->value('id');

    Livewire::test(CreateRateVersion::class)
        ->fillForm([
            'name' => 'Spring rates', 'code' => 'RV-2027-03', 'effective_from' => '2027-03-01',
            "matrix.s{$red}.t{$economy}.min" => '1700', "matrix.s{$red}.t{$economy}.max" => '2000',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $created = RateVersion::query()->where('code', 'RV-2027-03')->sole();
    expect($created->status)->toBe(RateVersionStatus::Draft)
        ->and($created->rateLines()->count())->toBe(1);

    $active = RateVersion::query()->where('code', 'RV-PLACEHOLDER')->sole();
    Livewire::test(EditRateVersion::class, ['record' => $active->getRouteKey()])
        ->assertActionHidden('activate')
        ->callAction('verify', ['note' => 'Confirmed by the client on call 2026-11-20'])
        ->assertNotified('Version marked as client-verified');
    expect($active->fresh()->is_verified)->toBeTrue();
});
