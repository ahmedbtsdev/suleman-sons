<?php

declare(strict_types=1);

use App\Filament\Widgets;
use App\Models\EmailLog;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\TrackingEvent;
use App\Services\Dashboard\EstimatorKpis;
use App\Services\Dashboard\LaunchChecklist;
use App\Services\Dashboard\LeadKpis;
use App\Services\Dashboard\SystemHealth;
use App\Settings\SystemSettings;
use App\Support\Dashboard\Period;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

// M13 dashboard (BACKEND-PLAN 11): KPIs, period filter, visibility per role, caching, launch checklist.

beforeEach(function (): void {
    Storage::fake('backups');
    seedRoles();
    $this->admin = staff('admin');
});

function dashLead(array $attributes): Lead
{
    $lead = Lead::factory()->create();
    $lead->forceFill($attributes)->saveQuietly();

    return $lead->fresh();
}

it('resolves the period presets, the previous period and the auto bucket', function (): void {
    $now = CarbonImmutable::parse('2026-11-15 12:00', 'Asia/Karachi');

    $p = Period::fromFilters(['period' => '7d'], $now);
    expect($p->from->toDateString())->toBe('2026-11-09')
        ->and($p->to->toDateString())->toBe('2026-11-15')
        ->and($p->days())->toBe(7)
        ->and($p->bucket())->toBe('day')
        ->and($p->previous()->from->toDateString())->toBe('2026-11-02')
        ->and($p->previous()->to->toDateString())->toBe('2026-11-08');

    expect(Period::fromFilters(['period' => '90d'], $now)->bucket())->toBe('week')
        ->and(Period::fromFilters(['period' => 'year'], $now)->bucket())->toBe('month')
        ->and(Period::fromFilters(null, $now)->preset)->toBe('30d')
        ->and(Period::fromFilters(['period' => 'bogus'], $now)->preset)->toBe('30d');

    $custom = Period::fromFilters(['period' => 'custom', 'from' => '2026-10-10', 'to' => '2026-10-01'], $now);
    expect($custom->from->toDateString())->toBe('2026-10-01')->and($custom->to->toDateString())->toBe('2026-10-10');
});

it('computes the lead KPIs and excludes spam and merged leads', function (): void {
    $period = Period::fromFilters(['period' => '7d']);
    $in = now()->subDays(2);

    dashLead(['created_at' => $in, 'status' => 'new']);
    dashLead(['created_at' => $in, 'status' => 'contacted', 'first_contacted_at' => $in->copy()->addMinutes(30)]);
    dashLead(['created_at' => $in, 'status' => 'won', 'first_contacted_at' => $in->copy()->addMinutes(90), 'closed_at' => now()->subDay(), 'won_value_pkr' => 5_000_000]);
    dashLead(['created_at' => $in, 'status' => 'won', 'first_contacted_at' => $in->copy()->addMinutes(150), 'closed_at' => now()->subDay(), 'won_value_pkr' => 2_000_000]);
    dashLead(['created_at' => $in, 'status' => 'lost', 'first_contacted_at' => $in->copy()->addMinutes(10), 'closed_at' => now()->subDay()]);
    dashLead(['created_at' => now()->subDays(20), 'status' => 'lost', 'closed_at' => now()->subDays(19)]); // closed outside the period
    // Excluded everywhere:
    dashLead(['created_at' => $in, 'status' => 'spam', 'is_spam' => true]);
    $target = dashLead(['created_at' => now()->subDays(30), 'status' => 'contacted']);
    dashLead(['created_at' => $in, 'status' => 'new', 'merged_into_id' => $target->id]);

    $kpis = new LeadKpis($this->admin);

    expect($kpis->newLeads($period))->toBe(5)
        ->and($kpis->openLeads())->toBe(3) // new + contacted + the merge target (contacted)
        ->and($kpis->conversionRate($period))->toBe(66.7)
        ->and($kpis->medianFirstResponseSeconds($period))->toBe(60 * 60) // median of 10, 30, 90, 150 min = 60 min
        ->and($kpis->wonValue($period))->toBe(7_000_000)
        ->and($kpis->openByStatus())->toMatchArray(['new' => 1, 'contacted' => 2])
        ->and($kpis->bySource($period))->toBe(['enquiry_form' => 5]);

    $series = $kpis->overTime($period);
    expect($series['buckets'])->toHaveCount(7)
        ->and(array_sum($series['series']['enquiry_form']))->toBe(5)
        ->and(array_sum($kpis->dailyNew($period)))->toBe(5);
});

it('limits sales users to the leads they can see', function (): void {
    $sales = staff('sales');
    $other = staff('sales');
    dashLead(['assigned_to' => $sales->id]);
    dashLead(['assigned_to' => null]);
    dashLead(['assigned_to' => $other->id]);

    expect((new LeadKpis($sales))->openLeads())->toBe(2)
        ->and((new LeadKpis($this->admin))->openLeads())->toBe(3);
});

it('computes the estimator and tracking KPIs', function (): void {
    foreach (['estimator_started', 'estimator_started', 'estimator_started', 'estimator_started', 'estimator_completed', 'whatsapp_click', 'phone_click', 'assistant_completed'] as $event) {
        TrackingEvent::query()->create(['event' => $event, 'page_path' => '/']);
    }
    TrackingEvent::query()->create(['event' => 'whatsapp_click', 'page_path' => '/'])->forceFill(['created_at' => now()->subDays(60)])->save();

    $kpis = new EstimatorKpis;
    $t = $kpis->tracking(Period::fromFilters(['period' => '7d']));
    expect($t)->toMatchArray(['whatsapp' => 1, 'phone' => 1, 'started' => 4, 'completed' => 1, 'completion' => 25.0, 'assistant' => 1]);

    $s = $kpis->summary(Period::fromFilters(['period' => '30d']));
    expect($s['estimates'])->toBe(0)->and($s['conversion'])->toBeNull()->and($s['placeholder'])->toBeTrue();
});

it('renders every widget for a super admin with each period', function (string $period): void {
    $this->actingAs(staff('super_admin'));
    dashLead(['created_at' => now()->subDay()]);
    FollowUp::query()->create(['lead_id' => Lead::query()->value('id'), 'assigned_to' => auth()->id(), 'due_at' => now()->subHour(), 'type' => 'call']);

    foreach ([
        Widgets\LaunchChecklistWidget::class, Widgets\LeadStatsOverview::class, Widgets\LeadsByStatusChart::class,
        Widgets\LeadsBySourceChart::class, Widgets\LeadsOverTimeChart::class, Widgets\FollowUpsDueTodayTable::class,
        Widgets\RecentLeadsTable::class, Widgets\EstimatorStatsOverview::class, Widgets\TrackingStatsOverview::class,
        Widgets\SystemHealthWidget::class,
    ] as $widget) {
        Livewire::test($widget, ['pageFilters' => ['period' => $period]])->assertOk();
    }

    $this->get('/admin')->assertOk();
})->with(['today', '7d', '30d', '90d', 'year', 'custom']);

it('shows each role only the widgets it is permitted', function (string $role, array $visible): void {
    $this->actingAs(staff($role));

    $all = [
        'checklist' => Widgets\LaunchChecklistWidget::class,
        'leads' => Widgets\LeadStatsOverview::class,
        'charts' => Widgets\LeadsBySourceChart::class,
        'followups' => Widgets\FollowUpsDueTodayTable::class,
        'recent' => Widgets\RecentLeadsTable::class,
        'estimator' => Widgets\EstimatorStatsOverview::class,
        'tracking' => Widgets\TrackingStatsOverview::class,
        'health' => Widgets\SystemHealthWidget::class,
    ];

    foreach ($all as $key => $class) {
        expect($class::canView())->toBe(in_array($key, $visible, true), "{$role} / {$key}");
    }

    $this->get('/admin')->assertOk();
})->with([
    'super_admin' => ['super_admin', ['checklist', 'leads', 'charts', 'followups', 'recent', 'estimator', 'tracking', 'health']],
    'admin' => ['admin', ['checklist', 'leads', 'charts', 'followups', 'recent', 'estimator', 'tracking', 'health']],
    'content_editor' => ['content_editor', []],
    'sales' => ['sales', ['leads', 'charts', 'followups', 'recent', 'estimator', 'tracking']],
    'viewer' => ['viewer', ['leads', 'charts', 'followups', 'recent', 'estimator', 'tracking']],
]);

it('lists only my follow-ups for sales and all for admins, overdue included', function (): void {
    $sales = staff('sales');
    $lead = dashLead([]);
    FollowUp::query()->create(['lead_id' => $lead->id, 'assigned_to' => $sales->id, 'due_at' => now()->subDay(), 'type' => 'call']);
    FollowUp::query()->create(['lead_id' => $lead->id, 'assigned_to' => $this->admin->id, 'due_at' => now()->startOfDay()->addHours(23), 'type' => 'call']);
    FollowUp::query()->create(['lead_id' => $lead->id, 'assigned_to' => $sales->id, 'due_at' => now()->addDays(2), 'type' => 'call']);

    expect(Widgets\FollowUpsDueTodayTable::dueQuery($sales)->count())->toBe(1)
        ->and(Widgets\FollowUpsDueTodayTable::dueQuery($this->admin)->count())->toBe(2);
});

it('caches widget figures for 60 seconds per user and period', function (): void {
    $this->actingAs($this->admin);
    dashLead(['created_at' => now()->subHour()]);

    Livewire::test(Widgets\LeadStatsOverview::class, ['pageFilters' => ['period' => '7d']])->assertSee('New leads');
    $key = Widgets\LeadStatsOverview::dashboardCacheKey(Widgets\LeadStatsOverview::class, 'stats', Period::fromFilters(['period' => '7d']));

    expect(Cache::get($key)['new'])->toBe(1);
    dashLead(['created_at' => now()->subHour()]);
    expect(Cache::get($key)['new'])->toBe(1); // still cached

    $this->travel(61)->seconds();
    Livewire::test(Widgets\LeadStatsOverview::class, ['pageFilters' => ['period' => '7d']]);
    expect(Cache::get($key)['new'])->toBe(2)
        ->and($key)->toContain(':u'.$this->admin->id.':');
});

it('keeps the launch checklist red until the 13.4 items are done, and lets an admin dismiss it', function (): void {
    $checklist = new LaunchChecklist;
    $red = array_column($checklist->blockers(), 'key');
    expect($red)->toContain('contact', 'smtp', 'legal', 'backups')->and($checklist->isGreen())->toBeFalse();

    EmailLog::query()->create(['template_key' => LaunchChecklist::SMTP_TEST_TEMPLATE, 'to_address' => 'a@example.com', 'subject' => 't', 'status' => 'sent', 'sent_at' => now()]);
    expect(array_column((new LaunchChecklist)->blockers(), 'key'))->not->toContain('smtp');

    $this->actingAs($this->admin);
    Livewire::test(Widgets\LaunchChecklistWidget::class)->assertSee('Launch checklist')->call('dismiss');
    expect(app(SystemSettings::class)->launch_checklist_dismissed)->toBeTrue()
        ->and(Widgets\LaunchChecklistWidget::canView())->toBeFalse();
});

it('writes the scheduler heartbeat and reports it fresh', function (): void {
    Cache::forget(SystemHealth::HEARTBEAT_KEY);
    expect(SystemHealth::heartbeatIsFresh())->toBeFalse();

    Artisan::call('schedule:heartbeat');
    expect(SystemHealth::heartbeatIsFresh())->toBeTrue();

    $this->travel(6)->minutes();
    expect(SystemHealth::heartbeatIsFresh())->toBeFalse();
});
