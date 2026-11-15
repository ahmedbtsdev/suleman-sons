<?php

declare(strict_types=1);

use App\Actions\Leads\AddLeadNote;
use App\Actions\Leads\AssignLead;
use App\Actions\Leads\ChangeLeadStatus;
use App\Actions\Leads\MergeLeads;
use App\Enums\LeadNoteType;
use App\Enums\LeadStatus;
use App\Models\Estimate;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\LeadStatusHistory;
use App\Models\Tag;
use App\Notifications\Leads\DailyDigestNotification;
use App\Notifications\Leads\FollowUpReminderNotification;
use App\Notifications\Leads\LeadAssignedNotification;
use App\Notifications\Leads\NewLeadNotification;
use App\Settings\LeadSettings;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\LeadsEstimatorPermissionsSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\Models\Activity;
use Tests\Unit\Estimator\Support\DbFixture;

// Tests 33 and 34 (16.2) plus assignment, merge and "mark not spam".

beforeEach(function (): void {
    Notification::fake();
    seedRoles();
    (new LeadsEstimatorPermissionsSeeder)->run();
    $this->admin = staff('admin');
});

it('33: enforces the allowed transitions, requires a lost reason, writes history and sets first_contacted_at once', function (): void {
    $lead = Lead::factory()->create();
    $action = app(ChangeLeadStatus::class);

    expect(fn () => $action->handle($lead, LeadStatus::Won, $this->admin))->toThrow(ValidationException::class);

    $action->handle($lead, LeadStatus::Contacted, $this->admin, 'Called');
    $firstContact = $lead->fresh()->first_contacted_at;
    expect($firstContact)->not->toBeNull();

    expect(fn () => $action->handle($lead, LeadStatus::Lost, $this->admin))->toThrow(ValidationException::class);
    expect(fn () => $action->handle($lead, LeadStatus::Lost, $this->admin, null, ['lost_reason' => 'other']))
        ->toThrow(ValidationException::class); // "other" needs text

    $this->travel(2)->hours();
    $action->handle($lead, LeadStatus::Lost, $this->admin, null, ['lost_reason' => 'price']);
    expect($lead->fresh()->closed_at)->not->toBeNull()->and($lead->fresh()->lost_reason?->value)->toBe('price');

    $action->handle($lead, LeadStatus::Contacted, $this->admin, 'Reopened'); // lost → contacted (reopen)
    $fresh = $lead->fresh();
    expect($fresh->first_contacted_at->equalTo($firstContact))->toBeTrue()
        ->and($fresh->closed_at)->toBeNull()
        ->and($fresh->lost_reason)->toBeNull();

    $action->handle($lead, LeadStatus::SiteVisit, $this->admin);
    $action->handle($lead, LeadStatus::Quoted, $this->admin);
    $action->handle($lead, LeadStatus::Won, $this->admin, null, ['won_value_pkr' => '6500000']);
    $fresh = $lead->fresh();
    expect($fresh->site_visit_at)->not->toBeNull()->and($fresh->quoted_at)->not->toBeNull()
        ->and($fresh->won_value_pkr)->toBe(6500000)
        ->and($fresh->status)->toBe(LeadStatus::Won);

    expect(LeadStatusHistory::query()->where('lead_id', $lead->id)->orderBy('id')->pluck('to_status')->map->value->all())
        ->toBe(['contacted', 'lost', 'contacted', 'site_visit', 'quoted', 'won'])
        ->and(LeadStatusHistory::query()->first()->user_id)->toBe($this->admin->id);

    expect(Activity::query()->where('log_name', 'leads')->where('event', 'status_changed')->count())->toBe(6);
});

it('33b: a call note counts as first contact', function (): void {
    $lead = Lead::factory()->create();
    app(AddLeadNote::class)->handle($lead, LeadNoteType::Note, 'Internal note', $this->admin);
    expect($lead->fresh()->first_contacted_at)->toBeNull();

    app(AddLeadNote::class)->handle($lead, LeadNoteType::Call, 'Spoke to the customer', $this->admin);
    expect($lead->fresh()->first_contacted_at)->not->toBeNull();
});

it('34: sends the follow-up reminder exactly once', function (): void {
    $sales = staff('sales');
    $due = FollowUp::factory()->create(['assigned_to' => $sales->id, 'due_at' => now()->addMinutes(10)]);
    $later = FollowUp::factory()->create(['assigned_to' => $sales->id, 'due_at' => now()->addHours(3)]);
    $unassigned = FollowUp::factory()->create(['assigned_to' => null, 'due_at' => now()->subHour()]);

    $this->artisan('leads:send-followup-reminders')->assertSuccessful();
    $this->artisan('leads:send-followup-reminders')->assertSuccessful();

    Notification::assertSentToTimes($sales, FollowUpReminderNotification::class, 1);
    expect($due->fresh()->reminder_sent_at)->not->toBeNull()
        ->and($later->fresh()->reminder_sent_at)->toBeNull()
        ->and($unassigned->fresh()->reminder_sent_at)->toBeNull();
});

it('assigns manually (sales may only self-assign) and by round robin, notifying the assignee', function (): void {
    $s1 = staff('sales', ['accepts_leads' => true]);
    $s2 = staff('sales', ['accepts_leads' => true]);
    staff('sales', ['accepts_leads' => false]);
    $lead = Lead::factory()->create();

    app(AssignLead::class)->assign($lead, $s1, $this->admin);
    expect($lead->fresh()->assigned_to)->toBe($s1->id);
    Notification::assertSentTo($s1, LeadAssignedNotification::class);

    $unassigned = Lead::factory()->create();
    expect(fn () => app(AssignLead::class)->assign($unassigned, $s1, $s2))
        ->toThrow(AuthorizationException::class);
    app(AssignLead::class)->assign($unassigned, $s2, $s2); // self-assign
    expect($unassigned->fresh()->assigned_to)->toBe($s2->id);

    $settings = app(LeadSettings::class);
    $settings->assignment_mode = 'round_robin';
    $settings->last_assigned_user_id = null;
    $settings->save();

    $picked = collect(range(1, 3))->map(function () {
        $l = Lead::factory()->create();
        app(AssignLead::class)->autoAssignIfConfigured($l);

        return $l->fresh()->assigned_to;
    })->all();

    expect($picked)->toBe([$s1->id, $s2->id, $s1->id]);
});

it('merges a secondary lead into a primary', function (): void {
    $primary = Lead::factory()->create(['email' => null]);
    $secondary = Lead::factory()->create(['email' => 'second@example.com']);
    $secondary->notes()->create(['type' => 'note', 'body' => 'From secondary', 'occurred_at' => now()]);
    FollowUp::factory()->create(['lead_id' => $secondary->id]);
    $secondary->tags()->attach(Tag::findOrCreateByName('VIP'));

    app(MergeLeads::class)->handle($primary, $secondary, $this->admin);

    $primary->refresh();
    expect($primary->notes()->where('body', 'From secondary')->exists())->toBeTrue()
        ->and($primary->followUps()->count())->toBe(1)
        ->and($primary->tags->pluck('name')->all())->toBe(['VIP'])
        ->and($primary->email)->toBe('second@example.com')
        ->and($primary->submissions_count)->toBe(2);

    $gone = Lead::withTrashed()->find($secondary->id);
    expect($gone->trashed())->toBeTrue()->and($gone->merged_into_id)->toBe($primary->id);
});

it('restores a spam lead with "mark not spam" and sends the skipped notifications', function (): void {
    $lead = Lead::factory()->status('spam')->create();

    app(ChangeLeadStatus::class)->markNotSpam($lead, $this->admin);

    expect($lead->fresh()->status)->toBe(LeadStatus::New)->and($lead->fresh()->is_spam)->toBeFalse();
    Notification::assertSentTo($this->admin, NewLeadNotification::class);
});

it('prunes spam leads after 30 days', function (): void {
    $old = Lead::factory()->status('spam')->create(['created_at' => now()->subDays(31)]);
    $recent = Lead::factory()->status('spam')->create();
    $real = Lead::factory()->create(['created_at' => now()->subDays(60)]);

    $this->artisan('leads:prune-spam')->assertSuccessful();

    expect(Lead::withTrashed()->find($old->id))->toBeNull()
        ->and(Lead::query()->find($recent->id))->not->toBeNull()
        ->and(Lead::query()->find($real->id))->not->toBeNull();
});

it('sends the daily digest to the configured roles', function (): void {
    Lead::factory()->count(2)->create();
    FollowUp::factory()->create(['due_at' => now()->subDay()]);

    $this->artisan('leads:daily-digest')->assertSuccessful();

    Notification::assertSentTo($this->admin, DailyDigestNotification::class,
        fn ($n) => $n->counts['new_leads'] === 3 && $n->counts['overdue'] === 1);
});

it('seeds 30 demo leads idempotently and demo:purge removes them', function (): void {
    DbFixture::seedConfig();
    DbFixture::version(['status' => 'active', 'effective_from' => now()->subYear()->toDateString()]);

    (new DemoDataSeeder)->run();
    (new DemoDataSeeder)->run();

    expect(Lead::query()->count())->toBe(30)
        ->and(Lead::query()->where('status', 'won')->count())->toBe(3)
        ->and(Estimate::query()->whereNotNull('lead_id')->count())->toBe(15);

    $this->artisan('demo:purge', ['--force' => true])->assertSuccessful();
    expect(Lead::withTrashed()->count())->toBe(0)->and(Estimate::query()->count())->toBe(0);
});
