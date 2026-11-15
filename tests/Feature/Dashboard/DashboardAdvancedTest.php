<?php

declare(strict_types=1);

use App\Actions\Leads\ChangeLeadStatus;
use App\Enums\EstimateSource;
use App\Enums\LeadStatus;
use App\Estimator\EstimateInput;
use App\Estimator\EstimatorEngine;
use App\Filament\Pages\Dashboard;
use App\Filament\Widgets;
use App\Models\Estimate;
use App\Models\Lead;
use App\Models\Material;
use App\Models\MaterialPrice;
use App\Models\NotFoundLog;
use App\Models\ProjectPackage;
use App\Models\RateVersion;
use App\Models\SeoMeta;
use App\Services\Dashboard\EstimatorDemand;
use App\Services\Dashboard\LeadFunnel;
use App\Services\Dashboard\LeadKpis;
use App\Services\Dashboard\SeoHealth;
use App\Services\Estimator\EstimateRecorder;
use App\Support\Dashboard\Period;
use Brick\Math\BigDecimal;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\PlaceholderRatesSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Unit\Estimator\Support\DbFixture;

// M13-advanced (track I): FunnelWidget, TopRequestedChart, MaterialPriceWatch, SeoHealthWidget and
// RecentActivityTable; the period filter and 60 s caching for them; per-role visibility; DemoDataSeeder
// and the KPI spot-checks against manual SQL (BACKEND-PLAN 11, M13 acceptance).

beforeEach(function (): void {
    Carbon::setTestNow(Carbon::parse('2026-11-20 10:00:00', 'Asia/Karachi'));
    Storage::fake('backups');
    Notification::fake();
    seedRoles();
    $this->admin = staff('admin');
});

afterEach(fn () => Carbon::setTestNow());

/** A lead created at $createdAt and walked through $path with ChangeLeadStatus (history rows written). */
function funnelLead(string $createdAt, array $path = [], array $attributes = []): Lead
{
    $lead = Lead::factory()->create();
    $lead->forceFill(array_merge(['created_at' => $createdAt, 'status' => 'new'], $attributes))->saveQuietly();
    foreach ($path as $status) {
        app(ChangeLeadStatus::class)->handle($lead->fresh(), $status, null, null, ['lost_reason' => 'price', 'won_value_pkr' => 1_000_000]);
    }

    return $lead->fresh();
}

function demandEstimate(array $overrides = [], EstimateSource $source = EstimateSource::Public): Estimate
{
    $input = EstimateInput::fromArray(DbFixture::inputArray());
    $result = app(EstimatorEngine::class)->calculate($input);
    $estimate = app(EstimateRecorder::class)->save($input, $result, $source, false, null, []);
    $estimate->forceFill($overrides)->save();

    return $estimate;
}

it('counts the funnel from the status history for the cohort created in the period', function (): void {
    $in = now()->subDays(3)->toDateTimeString();
    funnelLead($in);                                                                                          // new only
    funnelLead($in, [LeadStatus::Contacted]);
    funnelLead($in, [LeadStatus::Contacted, LeadStatus::SiteVisit, LeadStatus::Quoted]);
    funnelLead($in, [LeadStatus::Contacted, LeadStatus::Won]);                                                // skips site visit and quoted
    funnelLead($in, [LeadStatus::Contacted, LeadStatus::Lost]);
    funnelLead($in, [LeadStatus::Spam]);                                                                      // excluded
    funnelLead(now()->subDays(40)->toDateTimeString(), [LeadStatus::Contacted, LeadStatus::Quoted, LeadStatus::Won]); // outside the cohort

    $stages = collect((new LeadFunnel($this->admin))->stages(Period::fromFilters(['period' => '7d'])))->pluck('count', 'status');
    expect($stages->all())->toBe(['new' => 5, 'contacted' => 4, 'site_visit' => 2, 'quoted' => 2, 'won' => 1]);

    $pct = collect((new LeadFunnel($this->admin))->stages(Period::fromFilters(['period' => '7d'])))->pluck('pct', 'status');
    expect($pct['contacted'])->toBe(80.0)->and($pct['won'])->toBe(20.0);

    // Sales: only assigned + unassigned leads.
    $sales = staff('sales');
    funnelLead($in, [LeadStatus::Contacted], ['assigned_to' => staff('sales')->id]);
    expect((new LeadFunnel($sales))->stages(Period::fromFilters(['period' => '7d']))[0]['count'])->toBe(5)
        ->and((new LeadFunnel($this->admin))->stages(Period::fromFilters(['period' => '7d']))[0]['count'])->toBe(6);

    $this->actingAs($this->admin);
    Livewire::test(Widgets\FunnelWidget::class, ['pageFilters' => ['period' => '7d']])
        ->assertSee('Lead funnel')->assertSeeHtml('data-stage="won" data-count="1"');
});

it('lists the top requested project types, plot sizes, tiers and add-ons, without admin tests', function (): void {
    DbFixture::seedConfig();
    DbFixture::version(['status' => 'active', 'effective_from' => now()->subYear()->toDateString()]);
    $complete = (int) ProjectPackage::query()->where('key', '!=', 'grey_structure')->orderBy('sort')->value('id');

    demandEstimate();
    demandEstimate();
    demandEstimate(['project_package_id' => $complete, 'marla_count' => '10.00']);
    demandEstimate(['marla_count' => '20.00']);
    demandEstimate(['marla_count' => '8.50']);
    demandEstimate([], EstimateSource::AdminTest);                     // excluded
    demandEstimate(['created_at' => now()->subDays(60)]);              // outside the period

    $demand = new EstimatorDemand;
    $period = Period::fromFilters(['period' => '30d']);
    $packages = $demand->top('packages', $period);

    expect(array_values($packages))->toBe([4, 1])
        ->and(array_key_first($packages))->toBe((string) ProjectPackage::query()->where('key', 'grey_structure')->first()->getTranslation('name', 'en'))
        ->and($demand->top('plots', $period))->toBe(['5 marla' => 2, '10 marla' => 1, '1 kanal' => 1, 'Other' => 1])
        ->and(array_sum($demand->top('tiers', $period)))->toBe(5)
        ->and(array_values($demand->top('addons', $period)))->toBe([5]);

    $this->actingAs($this->admin);
    $widget = Livewire::test(Widgets\TopRequestedChart::class, ['pageFilters' => ['period' => '30d']])->assertOk();
    expect($widget->instance()->counts())->toBe($packages);
    $widget->set('filter', 'plots');
    expect($widget->instance()->counts())->toBe(['5 marla' => 2, '10 marla' => 1, '1 kanal' => 1, 'Other' => 1]);
});

it('watches material prices: latest price, change vs the active baseline and over the period', function (): void {
    DbFixture::seedConfig();
    (new PlaceholderRatesSeeder)->run();
    $steel = Material::query()->where('key', 'steel')->firstOrFail();
    $baseline = (string) RateVersion::query()->where('code', 'RV-PLACEHOLDER')->value('material_baseline')[(string) $steel->id];

    // The placeholder price is today's; give it a dated history: 40 days ago at the baseline, now +10 %.
    MaterialPrice::query()->where('material_id', $steel->id)->update(['effective_on' => now()->subDays(40)->toDateString()]);
    MaterialPrice::query()->create(['material_id' => $steel->id, 'price' => (string) BigDecimal::of($baseline)->multipliedBy('1.1')->toScale(2), 'effective_on' => now()->subDays(2)->toDateString(), 'is_placeholder' => true]);

    $this->actingAs($this->admin);
    $component = Livewire::test(Widgets\MaterialPriceWatch::class, ['pageFilters' => ['period' => '30d']])
        ->assertOk()
        ->assertSee('Material price watch')
        ->assertCanSeeTableRecords(Material::query()->get())
        ->assertSee('+10.0 %')
        ->assertSee('PLACEHOLDER');

    $widget = $component->instance();
    expect($widget->changeInPeriod($steel->load('latestPrice')))->toBe('+10.0 %');

    // "Today" starts after the rise (2 days ago), so the period change is 0.
    $today = Livewire::test(Widgets\MaterialPriceWatch::class, ['pageFilters' => ['period' => 'today']])->instance();
    expect($today->changeInPeriod($steel->fresh()->load('latestPrice')))->toBe('0.0 %');
});

it('summarises SEO health: average score, missing alt, open 404s in the period and noindex records', function (): void {
    SeoMeta::query()->insert([
        ['seoable_type' => 'page', 'seoable_id' => 1, 'locale' => 'en', 'seo_score' => 90, 'robots_index' => true, 'created_at' => now(), 'updated_at' => now()],
        ['seoable_type' => 'page', 'seoable_id' => 2, 'locale' => 'en', 'seo_score' => 61, 'robots_index' => false, 'created_at' => now(), 'updated_at' => now()],
        ['seoable_type' => 'page', 'seoable_id' => 3, 'locale' => 'en', 'seo_score' => null, 'robots_index' => true, 'created_at' => now(), 'updated_at' => now()],
    ]);
    $row = fn (string $path, int $hits, $seen, bool $ignored = false): array => [
        'path' => $path, 'path_hash' => hash('sha256', $path), 'hits' => $hits, 'first_seen_at' => $seen, 'last_seen_at' => $seen,
        'is_ignored' => $ignored, 'created_at' => now(), 'updated_at' => now(),
    ];
    NotFoundLog::query()->insert([
        $row('/old-a', 12, now()->subDay()),
        $row('/old-b', 3, now()->subDays(2)),
        $row('/ignored', 50, now()->subDay(), true),
        $row('/stale', 99, now()->subDays(40)),
    ]);

    $d = (new SeoHealth)->summary(Period::fromFilters(['period' => '7d']));
    expect($d['avg_score'])->toBe(76)
        ->and($d['audited'])->toBe(2)
        ->and($d['not_found'])->toBe(2)
        ->and($d['not_found_top'])->toBe([['path' => '/old-a', 'hits' => 12], ['path' => '/old-b', 'hits' => 3]])
        ->and($d['noindex'])->toBe(1)
        ->and($d['indexing_allowed'])->toBeFalse();

    expect((new SeoHealth)->summary(Period::fromFilters(['period' => '90d']))['not_found'])->toBe(3);

    $this->actingAs(staff('content_editor'));
    Livewire::test(Widgets\SeoHealthWidget::class, ['pageFilters' => ['period' => '7d']])
        ->assertSee('Average SEO score')->assertSee('76 / 100')->assertSee('/old-a (12)')->assertSee('Images missing alt');
});

it('shows recent activity of the period: everything for admins, content logs only for a content editor', function (): void {
    activity('content')->log('Published service "Grey structure"');
    activity('settings')->log('Updated mail settings');
    activity('leads')->performedOn(funnelLead(now()->toDateTimeString()))->log('Status changed from new to contacted');
    activity('auth')->log('Login succeeded for someone@example.com');
    activity('content')->log('Old publish');
    DB::table('activity_log')->where('description', 'Old publish')->update(['created_at' => now()->subDays(60)]);

    $period = Period::fromFilters(['period' => '30d']);
    $adminRows = Widgets\RecentActivityTable::activityQuery($this->admin, $period)->pluck('description')->all();
    expect($adminRows)->toContain('Published service "Grey structure"', 'Updated mail settings', 'Status changed from new to contacted')
        ->not->toContain('Login succeeded for someone@example.com')
        ->not->toContain('Old publish');

    $editor = staff('content_editor');
    expect(Widgets\RecentActivityTable::activityQuery($editor, $period)->pluck('description')->all())
        ->toBe(['Published service "Grey structure"']);

    $this->actingAs($this->admin);
    Livewire::test(Widgets\RecentActivityTable::class, ['pageFilters' => ['period' => '30d']])
        ->assertSee('Recent activity')
        ->assertSee('Updated mail settings')
        ->assertSee('Lead SS-L-')
        ->assertDontSee('someone@example.com');
});

it('renders every Phase 2 widget for a super admin with each period, and the dashboard lists them', function (string $period): void {
    DbFixture::seedConfig();
    (new PlaceholderRatesSeeder)->run();
    $this->actingAs(staff('super_admin'));
    funnelLead(now()->subDay()->toDateTimeString(), [LeadStatus::Contacted]);

    foreach ([
        Widgets\FunnelWidget::class, Widgets\TopRequestedChart::class, Widgets\MaterialPriceWatch::class,
        Widgets\SeoHealthWidget::class, Widgets\RecentActivityTable::class,
    ] as $widget) {
        Livewire::test($widget, ['pageFilters' => ['period' => $period, 'from' => '2026-11-01', 'to' => '2026-11-20']])->assertOk();
    }

    expect((new Dashboard)->getWidgets())->toContain(
        Widgets\FunnelWidget::class, Widgets\TopRequestedChart::class, Widgets\MaterialPriceWatch::class,
        Widgets\SeoHealthWidget::class, Widgets\RecentActivityTable::class,
    );
    $this->get('/admin')->assertOk();
})->with(['today', '7d', '30d', '90d', 'year', 'custom']);

it('shows each role only the Phase 2 widgets it is permitted', function (string $role, array $visible): void {
    $this->actingAs(staff($role));

    $all = [
        'funnel' => Widgets\FunnelWidget::class,
        'top' => Widgets\TopRequestedChart::class,
        'materials' => Widgets\MaterialPriceWatch::class,
        'seo' => Widgets\SeoHealthWidget::class,
        'activity' => Widgets\RecentActivityTable::class,
    ];

    foreach ($all as $key => $class) {
        expect($class::canView())->toBe(in_array($key, $visible, true), "{$role} / {$key}");
    }

    $this->get('/admin')->assertOk();
})->with([
    'super_admin' => ['super_admin', ['funnel', 'top', 'materials', 'seo', 'activity']],
    'admin' => ['admin', ['funnel', 'top', 'materials', 'seo', 'activity']],
    'content_editor' => ['content_editor', ['seo', 'activity']],
    'sales' => ['sales', ['funnel', 'top', 'materials']],
    'viewer' => ['viewer', ['funnel', 'top', 'seo']],
]);

it('caches the Phase 2 widget figures for 60 seconds per user and period', function (): void {
    $this->actingAs($this->admin);
    funnelLead(now()->subHour()->toDateTimeString());

    Livewire::test(Widgets\FunnelWidget::class, ['pageFilters' => ['period' => '7d']]);
    $key = Widgets\FunnelWidget::dashboardCacheKey(Widgets\FunnelWidget::class, 'funnel', Period::fromFilters(['period' => '7d']));
    expect(Cache::get($key)[0]['count'])->toBe(1)->and($key)->toContain(':u'.$this->admin->id.':');

    funnelLead(now()->subHour()->toDateTimeString());
    Livewire::test(Widgets\FunnelWidget::class, ['pageFilters' => ['period' => '7d']]);
    expect(Cache::get($key)[0]['count'])->toBe(1); // still cached

    $this->travel(61)->seconds();
    Livewire::test(Widgets\FunnelWidget::class, ['pageFilters' => ['period' => '7d']]);
    expect(Cache::get($key)[0]['count'])->toBe(2);

    // Another period is another cache entry.
    Livewire::test(Widgets\SeoHealthWidget::class, ['pageFilters' => ['period' => '90d']]);
    expect(Cache::has(Widgets\SeoHealthWidget::dashboardCacheKey(Widgets\SeoHealthWidget::class, 'seo', Period::fromFilters(['period' => '90d']))))->toBeTrue();
});

it('M13 acceptance: with DemoDataSeeder loaded, 3 KPIs match manual SQL (spot-check)', function (): void {
    DbFixture::seedConfig();
    DbFixture::version(['status' => 'active', 'effective_from' => now()->subYear()->toDateString()]);
    staff('sales');
    (new DemoDataSeeder)->run();
    expect(Lead::query()->count())->toBe(30);

    $p30 = Period::fromFilters(['period' => '30d']);
    $p90 = Period::fromFilters(['period' => '90d']);
    $kpis = new LeadKpis($this->admin);

    // KPI 1: new leads in the last 30 days.
    $sqlNew = (int) DB::selectOne(
        "SELECT COUNT(*) c FROM leads WHERE deleted_at IS NULL AND is_spam = 0 AND status <> 'spam' AND merged_into_id IS NULL AND created_at BETWEEN ? AND ?",
        [$p30->from->toDateTimeString(), $p30->to->toDateTimeString()],
    )->c;
    expect($kpis->newLeads($p30))->toBe($sqlNew)->toBe(11);

    // KPI 2: conversion rate (won / (won + lost), closed in the last 30 days).
    $row = DB::selectOne(
        "SELECT SUM(status = 'won') w, SUM(status = 'lost') l FROM leads WHERE deleted_at IS NULL AND is_spam = 0 AND status <> 'spam' AND merged_into_id IS NULL AND closed_at BETWEEN ? AND ?",
        [$p30->from->toDateTimeString(), $p30->to->toDateTimeString()],
    );
    expect($kpis->conversionRate($p30))->toBe(round(((int) $row->w) * 100 / ((int) $row->w + (int) $row->l), 1))->toBe(50.0);

    // KPI 3: funnel "quoted" (reached quoted or won) for the 90-day cohort, from lead_status_history.
    $sqlQuoted = (int) DB::selectOne(
        "SELECT COUNT(DISTINCT l.id) c FROM leads l JOIN lead_status_history h ON h.lead_id = l.id
         WHERE l.deleted_at IS NULL AND l.is_spam = 0 AND l.status <> 'spam' AND l.merged_into_id IS NULL
           AND l.created_at BETWEEN ? AND ? AND h.to_status IN ('quoted', 'won')",
        [$p90->from->toDateTimeString(), $p90->to->toDateTimeString()],
    )->c;
    $funnel = collect((new LeadFunnel($this->admin))->stages($p90))->pluck('count', 'status');
    expect($funnel['quoted'])->toBe($sqlQuoted)->toBe(7)
        ->and($funnel->all())->toBe(['new' => 27, 'contacted' => 19, 'site_visit' => 11, 'quoted' => 7, 'won' => 3]);

    // Bonus: estimates by plot size (TopRequestedChart) against SQL.
    $sql5 = (int) DB::selectOne("SELECT COUNT(*) c FROM estimates WHERE source <> 'admin_test' AND marla_count = 5 AND created_at BETWEEN ? AND ?",
        [$p30->from->toDateTimeString(), $p30->to->toDateTimeString()])->c;
    expect((new EstimatorDemand)->top('plots', $p30)['5 marla'] ?? 0)->toBe($sql5)->toBe(15);
});

it('never runs DemoDataSeeder in production and DatabaseSeeder never calls it', function (): void {
    app()->detectEnvironment(fn (): string => 'production');
    (new DemoDataSeeder)->run();
    expect(Lead::query()->count())->toBe(0);
    app()->detectEnvironment(fn (): string => 'testing');

    expect(file_get_contents(database_path('seeders/DatabaseSeeder.php')))->not->toContain('DemoDataSeeder::class');
});
